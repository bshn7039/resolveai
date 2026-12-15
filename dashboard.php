<?php
/**
 * ResolveAI — Authenticated User & Admin Dashboard (Exp 10, Program 4)
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';

require_auth();

$userId = (int) $_SESSION['user_id'];
$fullName = (string) ($_SESSION['full_name'] ?? 'User');
$role = (string) ($_SESSION['role'] ?? 'user');

$allowedCategories = ['Network', 'Hardware', 'Software', 'Account', 'Other'];
$allowedPriorities = ['Low', 'Medium', 'High'];

$errors = [];
$flashSuccess = isset($_GET['created']) ? 'Ticket submitted successfully!' : '';
if (isset($_GET['deleted'])) {
    $flashSuccess = 'Ticket deleted.';
}

$old = [
    'title'       => '',
    'category'    => 'Network',
    'priority'    => 'Medium',
    'location'    => '',
    'description' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token expired. Please try submitting again.';
    }

    $old['title'] = trim((string) ($_POST['title'] ?? ''));
    $old['category'] = trim((string) ($_POST['category'] ?? 'Other'));
    $old['priority'] = trim((string) ($_POST['priority'] ?? 'Medium'));
    $old['location'] = trim((string) ($_POST['location'] ?? ''));
    $old['description'] = trim((string) ($_POST['description'] ?? ''));

    if (mb_strlen($old['title']) < 5 || mb_strlen($old['title']) > 150) {
        $errors[] = 'Title must be between 5 and 150 characters.';
    }
    if (!in_array($old['category'], $allowedCategories, true)) {
        $errors[] = 'Invalid ticket category.';
    }
    if (!in_array($old['priority'], $allowedPriorities, true)) {
        $errors[] = 'Invalid ticket priority.';
    }
    if (mb_strlen($old['description']) < 15) {
        $errors[] = 'Description must be at least 15 characters.';
    }
    if (mb_strlen($old['location']) > 100) {
        $errors[] = 'Location must be under 100 characters.';
    }

    if (!$errors) {
        $nextIdRow = $pdo->query('SELECT COALESCE(MAX(id), 0) + 1001 AS next_num FROM tickets')->fetch();
        $code = 'TKT-' . (int) ($nextIdRow['next_num'] ?? random_int(1001, 9999));

        $stmt = $pdo->prepare(
            'INSERT INTO tickets (ticket_code, user_id, title, category, priority, description, location, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $code,
            $userId,
            $old['title'],
            $old['category'],
            $old['priority'],
            $old['description'],
            $old['location'] !== '' ? $old['location'] : null,
            'Open',
        ]);
        header('Location: dashboard.php?created=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — ResolveAI</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/validate.js" defer></script>
  <script src="js/chart.js" defer></script>
  <script src="js/app.js" defer></script>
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
        <a href="about.html">About</a>
        <button type="button" id="themeToggle" class="btn btn-outline btn-sm">Dark Mode</button>
        <a href="logout.php" class="btn btn-outline btn-sm">Logout (<?= e($fullName) ?>)</a>
      </div>
    </nav>
  </header>

  <main class="container">
    <section class="section">
      <h1><?= $role === 'admin' ? 'IT Admin Control Desk' : 'My Support Dashboard' ?></h1>
      <p class="muted-text">
        Signed in as <strong><?= e($fullName) ?></strong>
        <span class="badge <?= $role === 'admin' ? 'badge-high' : 'badge-low' ?>"><?= e(strtoupper($role)) ?></span>
      </p>
      <?php if ($flashSuccess !== ''): ?>
        <div class="alert alert-success"><?= e($flashSuccess) ?></div>
      <?php endif; ?>
    </section>

    <section class="section two-col">
      <div class="card">
        <h2>Raise a Support Ticket</h2>
        <?php if ($errors): ?>
          <div id="ticketErrors" class="alert alert-error">
            <ul>
              <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php else: ?>
          <div id="ticketErrors" class="alert alert-error" hidden></div>
        <?php endif; ?>

        <form id="ticketForm" action="dashboard.php" method="post" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <div class="form-group">
            <label for="ticketTitle">Issue Title</label>
            <input type="text" id="ticketTitle" name="title" value="<?= e($old['title']) ?>" placeholder="e.g. Lab 302 Wi-Fi dropping frequently" required>
          </div>
          <div class="cards">
            <div class="form-group">
              <label for="ticketCategory">Category</label>
              <select id="ticketCategory" name="category">
                <?php foreach ($allowedCategories as $cat): ?>
                  <option value="<?= e($cat) ?>" <?= $old['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="ticketPriority">Priority</label>
              <select id="ticketPriority" name="priority">
                <?php foreach ($allowedPriorities as $prio): ?>
                  <option value="<?= e($prio) ?>" <?= $old['priority'] === $prio ? 'selected' : '' ?>><?= e($prio) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label for="locationInput">Campus Location (Optional)</label>
            <div class="filter-bar">
              <input type="text" id="locationInput" name="location" value="<?= e($old['location']) ?>" placeholder="Lab 302 or click Attach">
              <button type="button" id="locateBtn" class="btn btn-outline btn-sm">Attach My Location</button>
            </div>
            <p id="geoStatus" class="muted-text" aria-live="polite"></p>
          </div>
          <div class="form-group">
            <label for="ticketDesc">Detailed Description</label>
            <textarea id="ticketDesc" name="description" rows="3" placeholder="Describe symptoms, error message, or affected system..." required><?= e($old['description']) ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Submit Ticket</button>
        </form>
      </div>

      <div class="card">
        <h2>Live Status Analytics</h2>
        <p class="muted-text">Real-time distribution from MySQL (drawn on HTML5 Canvas).</p>
        <canvas id="statusChart" width="420" height="220" data-remote="true" aria-label="Ticket status analytics"></canvas>

        <hr>
        <h2>AI Level-1 Assistant <span class="badge badge-resolved"><span class="live-dot"></span> Triage</span></h2>
        <p class="muted-text">Describe your issue to get instant Level-1 steps plus suggested Category &amp; Priority.</p>
        <div class="form-group">
          <label for="aiPrompt">Ask ResolveAI</label>
          <textarea id="aiPrompt" rows="2" placeholder="e.g. Whole lab 302 Wi-Fi is down since morning..."></textarea>
        </div>
        <button type="button" id="aiAskBtn" class="btn btn-primary btn-sm">Ask AI Assistant</button>
        <div id="aiResponseBox" class="ai-box" hidden>
          <p id="aiReplyText"></p>
          <p class="muted-text">
            Suggested:
            <span id="aiCatBadge" class="badge badge-low"></span>
            <span id="aiPrioBadge" class="badge badge-medium"></span>
            <span id="aiSourceTag" class="muted-text"></span>
          </p>
          <button type="button" id="aiApplyBtn" class="btn btn-outline btn-sm">Apply Suggestion to Ticket Form</button>
        </div>
      </div>
    </section>

    <section class="section" id="ticketBoard" data-source="php/api_tickets.php" data-clickable="true">
      <h2><?= $role === 'admin' ? 'All Campus Tickets' : 'Your Support Tickets' ?></h2>
      <div class="card">
        <div class="filter-bar">
          <input type="search" id="ticketSearch" placeholder="Search tickets by code, title, category or location..." aria-label="Search tickets">
          <select id="statusFilter" aria-label="Filter by status">
            <option value="">All Statuses</option>
            <option value="Open">Open</option>
            <option value="In Progress">In Progress</option>
            <option value="Resolved">Resolved</option>
          </select>
        </div>
        <p id="ticketCount" class="muted-text"></p>
        <div id="ticketList" class="ticket-list"></div>
      </div>
    </section>
  </main>

  <footer>
    <p>&copy; 2026 ResolveAI Helpdesk · CE 209 Web Programming</p>
  </footer>
</body>
</html>
