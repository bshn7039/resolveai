<?php
/**
 * ResolveAI — Ticket Details, Reply Thread, Status Update & Delete (Exp 10, Program 5)
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';

require_auth();

$userId = (int) $_SESSION['user_id'];
$role = (string) ($_SESSION['role'] ?? 'user');
$isAdmin = ($role === 'admin');

$ticketId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$ticketId) {
    http_response_code(400);
    exit('Invalid ticket ID.');
}

$stmt = $pdo->prepare(
    'SELECT t.*, u.full_name AS author_name, u.department AS author_dept, u.roll_emp_id AS author_roll
     FROM tickets t
     JOIN users u ON u.id = t.user_id
     WHERE t.id = ?'
);
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    exit('Ticket not found.');
}

if (!$isAdmin && (int) $ticket['user_id'] !== $userId) {
    http_response_code(403);
    exit('Access denied. You can only view your own tickets.');
}

$error = '';
$allowedStatuses = ['Open', 'In Progress', 'Resolved'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Security token expired. Refresh and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'add_reply') {
            $message = trim((string) ($_POST['message'] ?? ''));
            if (mb_strlen($message) < 2) {
                $error = 'Reply message cannot be empty.';
            } else {
                $ins = $pdo->prepare('INSERT INTO ticket_replies (ticket_id, sender_id, message) VALUES (?, ?, ?)');
                $ins->execute([$ticketId, $userId, $message]);
                header("Location: ticket_view.php?id={$ticketId}");
                exit;
            }
        } elseif ($action === 'update_status') {
            if (!$isAdmin) {
                http_response_code(403);
                exit('Only admins can update ticket status.');
            }
            $newStatus = (string) ($_POST['status'] ?? '');
            if (!in_array($newStatus, $allowedStatuses, true)) {
                $error = 'Invalid status selected.';
            } else {
                $upd = $pdo->prepare('UPDATE tickets SET status = ? WHERE id = ?');
                $upd->execute([$newStatus, $ticketId]);
                header("Location: ticket_view.php?id={$ticketId}");
                exit;
            }
        } elseif ($action === 'delete_ticket') {
            $canDelete = $isAdmin || ((int) $ticket['user_id'] === $userId && $ticket['status'] === 'Open');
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

$replyStmt = $pdo->prepare(
    'SELECT r.message, r.created_at, u.full_name AS sender_name, u.role AS sender_role
     FROM ticket_replies r
     JOIN users u ON u.id = r.sender_id
     WHERE r.ticket_id = ?
     ORDER BY r.created_at ASC, r.id ASC'
);
$replyStmt->execute([$ticketId]);
$replies = $replyStmt->fetchAll();

$statusClass = $ticket['status'] === 'Open' ? 'badge-open' : ($ticket['status'] === 'In Progress' ? 'badge-progress' : 'badge-resolved');
$prioClass = $ticket['priority'] === 'High' ? 'badge-high' : ($ticket['priority'] === 'Medium' ? 'badge-medium' : 'badge-low');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($ticket['ticket_code']) ?> — ResolveAI</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/validate.js" defer></script>
</head>
<body>
  <header>
    <nav aria-label="Main Navigation">
      <a href="dashboard.php" class="brand">
        <img src="assets/logo.png" alt="ResolveAI logo" width="40" height="40">
        <span>ResolveAI</span>
      </a>
      <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="help.html">Help Centre</a>
        <button type="button" id="themeToggle" class="btn btn-outline btn-sm">Dark Mode</button>
        <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
      </div>
    </nav>
  </header>

  <main class="container">
    <p><a href="dashboard.php">&larr; Back to Dashboard</a></p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="section card">
      <div class="ticket-header">
        <div>
          <span class="muted-text"><?= e($ticket['ticket_code']) ?></span>
          <h1><?= e($ticket['title']) ?></h1>
        </div>
        <div class="badge-group">
          <span class="badge <?= e($prioClass) ?>"><?= e($ticket['priority']) ?></span>
          <span class="badge <?= e($statusClass) ?>"><?= e($ticket['status']) ?></span>
        </div>
      </div>

      <p><?= nl2br(e($ticket['description'])) ?></p>
      <p class="muted-text">
        Category: <strong><?= e($ticket['category']) ?></strong> ·
        Raised by: <strong><?= e($ticket['author_name']) ?></strong> (<?= e($ticket['author_roll']) ?>, <?= e($ticket['author_dept']) ?>)
        <?php if (!empty($ticket['location'])): ?>
          · Location: <strong><?= e($ticket['location']) ?></strong>
        <?php endif; ?>
        · Created: <?= e($ticket['created_at']) ?>
      </p>

      <div class="hero-actions">
        <a href="php/export_xml.php?id=<?= (int) $ticket['id'] ?>" class="btn btn-outline btn-sm">Export Ticket as XML</a>

        <?php if ($isAdmin || ((int) $ticket['user_id'] === $userId && $ticket['status'] === 'Open')): ?>
          <form action="ticket_view.php?id=<?= (int) $ticket['id'] ?>" method="post" onsubmit="return confirm('Delete this ticket permanently?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete_ticket">
            <button type="submit" class="btn btn-danger btn-sm">Delete Ticket</button>
          </form>
        <?php endif; ?>
      </div>

      <?php if ($isAdmin): ?>
        <hr>
        <form action="ticket_view.php?id=<?= (int) $ticket['id'] ?>" method="post" class="filter-bar">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="update_status">
          <label for="statusSelect"><strong>Admin Status Update:</strong></label>
          <select id="statusSelect" name="status">
            <?php foreach ($allowedStatuses as $st): ?>
              <option value="<?= e($st) ?>" <?= $ticket['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary btn-sm">Update Status</button>
        </form>
      <?php endif; ?>
    </section>

    <section class="section card">
      <h2>Reply Thread (<?= count($replies) ?>)</h2>
      <div class="ticket-list">
        <?php if (!$replies): ?>
          <p class="muted-text">No replies yet. Add an update below.</p>
        <?php endif; ?>
        <?php foreach ($replies as $rep): ?>
          <article class="card">
            <div class="ticket-header">
              <strong><?= e($rep['sender_name']) ?></strong>
              <span class="badge <?= $rep['sender_role'] === 'admin' ? 'badge-high' : 'badge-low' ?>">
                <?= e(strtoupper($rep['sender_role'])) ?>
              </span>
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
          <label for="replyMessage">Add a Reply</label>
          <textarea id="replyMessage" name="message" rows="3" placeholder="Write a troubleshooting note or update..." required></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Post Reply</button>
      </form>
    </section>
  </main>

  <footer>
    <p>&copy; 2026 ResolveAI Helpdesk · CE 209 Web Programming</p>
  </footer>
</body>
</html>
