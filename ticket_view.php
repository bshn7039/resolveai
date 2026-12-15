<?php
/**
 * ResolveAI — Incident Workspace, SLA Routing, Internal Notes & AI Drafts
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';

require_auth();

$userId = (int) $_SESSION['user_id'];
$staff = is_staff();
$admin = is_admin();

$ticketId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$ticketId) {
    http_response_code(400);
    exit('Invalid ticket ID.');
}

$stmt = $pdo->prepare(
    'SELECT t.*, u.full_name AS author_name, u.company_name, u.job_title, u.department AS author_dept,
            COALESCE(a.full_name, "Unassigned") AS assignee_name
     FROM tickets t
     JOIN users u ON u.id = t.user_id
     LEFT JOIN users a ON a.id = t.assigned_to
     WHERE t.id = ?'
);
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    exit('Ticket not found.');
}

if (!$staff && (int) $ticket['user_id'] !== $userId) {
    http_response_code(403);
    exit('Access denied. You can only view your own workspace tickets.');
}

$error = '';
$allowedStatuses = ['Open', 'In Progress', 'Waiting on Customer', 'Resolved'];
$allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];

$staffMembers = [];
if ($staff) {
    $staffMembers = $pdo->query("SELECT id, full_name, role FROM users WHERE role IN ('agent', 'admin') ORDER BY full_name ASC")->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Security token expired. Refresh and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'add_reply') {
            $message = trim((string) ($_POST['message'] ?? ''));
            $isInternal = ($staff && isset($_POST['is_internal'])) ? 1 : 0;
            if (mb_strlen($message) < 2) {
                $error = 'Reply message cannot be empty.';
            } else {
                $ins = $pdo->prepare('INSERT INTO ticket_replies (ticket_id, sender_id, is_internal, message) VALUES (?, ?, ?, ?)');
                $ins->execute([$ticketId, $userId, $isInternal, $message]);
                header("Location: ticket_view.php?id={$ticketId}");
                exit;
            }
        } elseif ($action === 'update_ticket') {
            if (!$staff) {
                http_response_code(403);
                exit('Only support agents or admins can update ticket routing.');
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
            $canDelete = $admin || ((int) $ticket['user_id'] === $userId && $ticket['status'] === 'Open');
            if (!$canDelete) {
                http_response_code(403);
                exit('Only admins or owners of Open tickets may delete this ticket.');
            }
            $del = $pdo->prepare('DELETE FROM tickets WHERE id = ?');
            $del->execute([$ticketId]);
            header('Location: dashboard.php?deleted=1');
            exit;
        }
    }
}

$replySql = 'SELECT r.message, r.is_internal, r.created_at, u.full_name AS sender_name, u.role AS sender_role
             FROM ticket_replies r
             JOIN users u ON u.id = r.sender_id
             WHERE r.ticket_id = ?';
if (!$staff) {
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($ticket['ticket_code']) ?> — ResolveAI Service Desk</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/validate.js" defer></script>
  <script src="js/app.js" defer></script>
</head>
<body>
  <header>
    <nav aria-label="Main Navigation">
      <a href="dashboard.php" class="brand">
        <img src="assets/logo.png" alt="ResolveAI logo" width="36" height="36">
        <span>ResolveAI</span>
        <span class="brand-tag"><?= $staff ? 'Agent Console' : 'Customer Portal' ?></span>
      </a>
      <div class="nav-links">
        <a href="dashboard.php">Queue</a>
        <a href="help.html">Knowledge Base</a>
        <button type="button" id="themeToggle" class="btn btn-outline btn-sm">Dark Mode</button>
        <a href="logout.php" class="btn btn-outline btn-sm">Sign Out</a>
      </div>
    </nav>
  </header>

  <main class="container">
    <p><a href="dashboard.php">&larr; Back to Ticket Queue</a></p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="section card">
      <div class="ticket-header">
        <div>
          <span class="muted-text"><?= e($ticket['ticket_code']) ?> · <?= e($ticket['product_area']) ?></span>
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
        Organization: <strong><?= e($ticket['company_name']) ?></strong> ·
        Requester: <strong><?= e($ticket['author_name']) ?></strong> (<?= e($ticket['job_title']) ?>, <?= e($ticket['author_dept']) ?>) ·
        Category: <strong><?= e($ticket['category']) ?></strong> ·
        Assigned To: <strong><?= e($ticket['assignee_name']) ?></strong>
        <?php if (!empty($ticket['location'])): ?>
          · Site: <strong><?= e($ticket['location']) ?></strong>
        <?php endif; ?>
      </p>

      <div class="hero-actions">
        <a href="php/export_xml.php?id=<?= (int) $ticket['id'] ?>" class="btn btn-outline btn-sm">Export Audit XML</a>

        <?php if ($admin || ((int) $ticket['user_id'] === $userId && $ticket['status'] === 'Open')): ?>
          <form action="ticket_view.php?id=<?= (int) $ticket['id'] ?>" method="post" onsubmit="return confirm('Delete this ticket permanently?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete_ticket">
            <button type="submit" class="btn btn-danger btn-sm">Delete Ticket</button>
          </form>
        <?php endif; ?>
      </div>

      <?php if ($staff): ?>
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
          <select name="assigned_to" aria-label="Assigned Engineer">
            <option value="">Unassigned</option>
            <?php foreach ($staffMembers as $sm): ?>
              <option value="<?= (int) $sm['id'] ?>" <?= (int) $ticket['assigned_to'] === (int) $sm['id'] ? 'selected' : '' ?>>
                <?= e($sm['full_name']) ?> (<?= e(strtoupper($sm['role'])) ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary btn-sm">Save Routing</button>
        </form>
      <?php endif; ?>
    </section>

    <section class="section card">
      <div class="section-header">
        <h2>Activity &amp; Reply Thread (<?= count($replies) ?>)</h2>
        <?php if ($staff): ?>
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
                  <span class="badge badge-progress">Internal Agent Note</span>
                <?php endif; ?>
                <span class="badge <?= in_array($rep['sender_role'], ['admin', 'agent'], true) ? 'badge-high' : 'badge-low' ?>">
                  <?= e(strtoupper($rep['sender_role'])) ?>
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
          <textarea id="replyMessage" name="message" rows="4" placeholder="Write a customer-facing update or troubleshooting step..." required></textarea>
        </div>
        <?php if ($staff): ?>
          <div class="form-group">
            <label>
              <input type="checkbox" name="is_internal" value="1">
              Save as Internal Agent Note (hidden from customer &amp; customer exports)
            </label>
          </div>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary">Send Update</button>
      </form>
    </section>
  </main>

  <footer>
    <p>&copy; 2026 ResolveAI Inc. · Enterprise AI Service Desk Platform</p>
  </footer>
</body>
</html>
