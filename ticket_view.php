<?php
/**
 * ResolveAI — Shared Ticket Detail Workspace (All 3 Roles, Server-Enforced Scope)
 * - platform_admin: sees any ticket across all workspaces
 * - business_manager: sees tickets belonging to their workspace_id
 * - customer: sees only their own tickets (never sees internal notes)
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';

require_role(['platform_admin', 'business_manager']);

$userId = (int) $_SESSION['user_id'];
$workspaceId = (int) ($_SESSION['workspace_id'] ?? 0);
$isPlatformAdmin = is_platform_admin();
$isManager = is_business_manager();
$isStaff = is_manager_or_admin();

$ticketId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$ticketId) {
    http_response_code(400);
    exit('Invalid ticket ID.');
}

$stmt = $pdo->prepare(
    'SELECT t.*, w.name AS workspace_name, w.slug AS workspace_slug,
            c.full_name AS customer_name, c.email AS customer_email, c.job_title AS customer_title,
            COALESCE(a.full_name, "Unassigned") AS assignee_name
     FROM tickets t
     JOIN workspaces w ON w.id = t.workspace_id
     JOIN users c ON c.id = t.customer_id
     LEFT JOIN users a ON a.id = t.assigned_to
     WHERE t.id = ?'
);
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    exit('Ticket not found.');
}

if ($isManager && (int) $ticket['workspace_id'] !== $workspaceId) {
    http_response_code(403);
    exit('Access denied. This ticket belongs to another business workspace.');
}
if (is_customer() && ((int) $ticket['customer_id'] !== $userId || (int) $ticket['workspace_id'] !== $workspaceId)) {
    http_response_code(403);
    exit('Access denied. You can only view your own support tickets.');
}

$error = '';
$allowedStatuses = ['Open', 'In Progress', 'Waiting on Customer', 'Resolved'];
$allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];

$staffMembers = [];
if ($isStaff) {
    $staffStmt = $pdo->prepare(
        "SELECT id, full_name, role FROM users
         WHERE role = 'platform_admin' OR (role = 'business_manager' AND workspace_id = ?)
         ORDER BY full_name ASC"
    );
    $staffStmt->execute([(int) $ticket['workspace_id']]);
    $staffMembers = $staffStmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Security token expired. Refresh and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'add_reply') {
            $message = trim((string) ($_POST['message'] ?? ''));
            $isInternal = ($isStaff && isset($_POST['is_internal'])) ? 1 : 0;
            if (mb_strlen($message) < 2) {
                $error = 'Reply message cannot be empty.';
            } else {
                $ins = $pdo->prepare('INSERT INTO ticket_replies (ticket_id, sender_id, is_internal, message) VALUES (?, ?, ?, ?)');
                $ins->execute([$ticketId, $userId, $isInternal, $message]);
                header("Location: ticket_view.php?id={$ticketId}");
                exit;
            }
        } elseif ($action === 'update_ticket') {
            if (!$isStaff) {
                http_response_code(403);
                exit('Only business managers or platform admins can update ticket routing.');
            }
            $newStatus = (string) ($_POST['status'] ?? $ticket['status']);
            $newPriority = (string) ($_POST['priority'] ?? $ticket['priority']);
            $assigneeRaw = (string) ($_POST['assigned_to'] ?? '');
            $assignedTo = ($assigneeRaw !== '' && ctype_digit($assigneeRaw)) ? (int) $assigneeRaw : null;

            if (!in_array($newStatus, $allowedStatuses, true) || !in_array($newPriority, $allowedPriorities, true)) {
                $error = 'Invalid status or priority selected.';
            } else {
                $resolvedAt = $newStatus === 'Resolved' ? ($ticket['resolved_at'] ?: date('Y-m-d H:i:s')) : null;
                $upd = $pdo->prepare('UPDATE tickets SET status = ?, priority = ?, assigned_to = ?, resolved_at = ? WHERE id = ?');
                $upd->execute([$newStatus, $newPriority, $assignedTo, $resolvedAt, $ticketId]);
                header("Location: ticket_view.php?id={$ticketId}");
                exit;
            }
        } elseif ($action === 'delete_ticket') {
            $canDelete = $isPlatformAdmin
                || ($isManager && (int) $ticket['workspace_id'] === $workspaceId)
                || (is_customer() && (int) $ticket['customer_id'] === $userId && $ticket['status'] === 'Open');
            if (!$canDelete) {
                http_response_code(403);
                exit('You do not have permission to delete this ticket.');
            }
            $del = $pdo->prepare('DELETE FROM tickets WHERE id = ?');
            $del->execute([$ticketId]);
            $redirect = $isPlatformAdmin ? 'admin.php' : ($isManager ? 'dashboard.php?deleted=1' : 'portal.php?workspace=' . urlencode((string) $ticket['workspace_slug']) . '&deleted=1');
            header("Location: {$redirect}");
            exit;
        }
    }
}

$replySql = 'SELECT r.message, r.is_internal, r.created_at, u.full_name AS sender_name, u.role AS sender_role
             FROM ticket_replies r
             JOIN users u ON u.id = r.sender_id
             WHERE r.ticket_id = ?';
if (!$isStaff) {
    $replySql .= ' AND r.is_internal = 0';
}
$replySql .= ' ORDER BY r.created_at ASC, r.id ASC';

$replyStmt = $pdo->prepare($replySql);
$replyStmt->execute([$ticketId]);
$replies = $replyStmt->fetchAll();

$statusClassMap = [
    'Open'                => 'badge-open',
    'In Progress'         => 'badge-progress',
    'Waiting on Customer' => 'badge-waiting',
    'Resolved'            => 'badge-resolved',
];
$prioClassMap = [
    'Critical' => 'badge-critical',
    'High'     => 'badge-high',
    'Medium'   => 'badge-medium',
    'Low'      => 'badge-low',
];

$statusClass = $statusClassMap[$ticket['status']] ?? 'badge-open';
$prioClass = $prioClassMap[$ticket['priority']] ?? 'badge-medium';
$slaBreached = ($ticket['status'] !== 'Resolved' && strtotime((string) $ticket['sla_due_at']) < time());
$backUrl = $isPlatformAdmin ? 'admin.php' : ($isManager ? 'dashboard.php' : 'portal.php?workspace=' . urlencode((string) $ticket['workspace_slug']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($ticket['ticket_code']) ?> — ResolveAI</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/validate.js" defer></script>
  <script src="js/app.js" defer></script>
</head>
<body>
  <header>
    <nav aria-label="Main Navigation">
      <a href="<?= e($backUrl) ?>" class="brand">
        <img src="assets/logo.png" alt="ResolveAI logo" width="36" height="36">
        <span>ResolveAI</span>
        <span class="brand-tag"><?= e($ticket['workspace_name']) ?></span>
      </a>
      <div class="nav-links">
        <a href="<?= e($backUrl) ?>">Back to Console</a>
        <a href="portal.php?workspace=<?= e(urlencode($ticket['workspace_slug'])) ?>">Customer Portal</a>
        <button type="button" id="themeToggle" class="btn btn-ghost btn-sm" aria-label="Toggle color theme">Dark</button>
        <a href="logout.php" class="btn btn-outline btn-sm">Sign Out</a>
      </div>
    </nav>
  </header>

  <main class="container">
    <p><a href="<?= e($backUrl) ?>">&larr; Back to Queue</a></p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="section card">
      <div class="ticket-header">
        <div>
          <span class="muted-text"><?= e($ticket['ticket_code']) ?> · <?= e($ticket['workspace_name']) ?> · <?= e($ticket['product_area']) ?></span>
          <h1><?= e($ticket['title']) ?></h1>
        </div>
        <div class="badge-group">
          <span class="badge <?= e($prioClass) ?>"><?= e($ticket['priority']) ?></span>
          <span class="badge <?= e($statusClass) ?>"><?= e($ticket['status']) ?></span>
          <?php if ($slaBreached): ?>
            <span class="badge badge-critical">SLA Breached</span>
          <?php else: ?>
            <span class="badge badge-low">SLA Due: <?= e($ticket['sla_due_at']) ?></span>
          <?php endif; ?>
        </div>
      </div>

      <p><?= nl2br(e($ticket['description'])) ?></p>
      <p class="muted-text">
        Customer: <strong><?= e($ticket['customer_name']) ?></strong> (<?= e($ticket['customer_email']) ?>) ·
        Category: <strong><?= e($ticket['category']) ?></strong> ·
        Owner: <strong><?= e($ticket['assignee_name']) ?></strong>
        <?php if (!empty($ticket['location'])): ?>
          · Site: <strong><?= e($ticket['location']) ?></strong>
        <?php endif; ?>
      </p>

      <div class="hero-actions">
        <a href="php/export_xml.php?id=<?= (int) $ticket['id'] ?>" class="btn btn-outline btn-sm">Export Audit XML</a>
        <?php if ($isPlatformAdmin || $isManager || (is_customer() && $ticket['status'] === 'Open')): ?>
          <form action="ticket_view.php?id=<?= (int) $ticket['id'] ?>" method="post" onsubmit="return confirm('Delete this ticket permanently?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete_ticket">
            <button type="submit" class="btn btn-danger btn-sm">Delete Ticket</button>
          </form>
        <?php endif; ?>
      </div>

      <?php if ($isStaff): ?>
        <hr>
        <form action="ticket_view.php?id=<?= (int) $ticket['id'] ?>" method="post" class="filter-bar">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="update_ticket">
          <select name="status" aria-label="Status">
            <?php foreach ($allowedStatuses as $st): ?>
              <option value="<?= e($st) ?>" <?= $ticket['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="priority" aria-label="Priority">
            <?php foreach ($allowedPriorities as $pr): ?>
              <option value="<?= e($pr) ?>" <?= $ticket['priority'] === $pr ? 'selected' : '' ?>><?= e($pr) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="assigned_to" aria-label="Assigned Owner">
            <option value="">Unassigned</option>
            <?php foreach ($staffMembers as $sm): ?>
              <option value="<?= (int) $sm['id'] ?>" <?= (int) $ticket['assigned_to'] === (int) $sm['id'] ? 'selected' : '' ?>>
                <?= e($sm['full_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary btn-sm">Save Routing</button>
        </form>
      <?php endif; ?>
    </section>

    <section class="section card">
      <div class="section-header">
        <h2>Conversation Thread (<?= count($replies) ?>)</h2>
        <?php if ($isStaff): ?>
          <button
            type="button"
            id="aiDraftBtn"
            class="btn btn-outline btn-sm"
            data-title="<?= e($ticket['title']) ?>"
            data-description="<?= e($ticket['description']) ?>"
            data-category="<?= e($ticket['category']) ?>">
            Draft Reply with DeepSeek AI
          </button>
        <?php endif; ?>
      </div>

      <div class="ticket-list">
        <?php if (!$replies): ?>
          <p class="muted-text">No replies yet. Post an update below.</p>
        <?php endif; ?>
        <?php foreach ($replies as $rep): ?>
          <?php $internal = ((int) $rep['is_internal'] === 1); ?>
          <article class="card <?= $internal ? 'reply-internal' : '' ?>">
            <div class="ticket-header">
              <strong><?= e($rep['sender_name']) ?></strong>
              <div class="badge-group">
                <?php if ($internal): ?>
                  <span class="badge badge-progress">Internal Note (Hidden from Customer)</span>
                <?php endif; ?>
                <span class="badge <?= $rep['sender_role'] === 'customer' ? 'badge-low' : 'badge-high' ?>">
                  <?= e(strtoupper(str_replace('_', ' ', $rep['sender_role']))) ?>
                </span>
              </div>
            </div>
            <p><?= nl2br(e($rep['message'])) ?></p>
            <p class="muted-text"><?= e($rep['created_at']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>

      <form action="ticket_view.php?id=<?= (int) $ticket['id'] ?>" method="post" class="section">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="add_reply">
        <div class="form-group">
          <label for="replyMessage">Post Reply</label>
          <textarea id="replyMessage" name="message" rows="4" placeholder="Write a response or update..." required></textarea>
        </div>
        <?php if ($isStaff): ?>
          <div class="form-group">
            <label>
              <input type="checkbox" name="is_internal" value="1">
              Save as Internal Note (visible only to your team &amp; platform admin)
            </label>
          </div>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary">Send Update</button>
      </form>
    </section>
  </main>

  <footer>
    <p>&copy; 2026 ResolveAI Inc. · Multi-Tenant Service Desk</p>
  </footer>
</body>
</html>
