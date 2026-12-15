<?php
/**
 * ResolveAI — Commercial Customer Portal & Agent Operations Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';

require_auth();

$userId = (int) $_SESSION['user_id'];
$fullName = (string) ($_SESSION['full_name'] ?? 'User');
$companyName = (string) ($_SESSION['company_name'] ?? 'Workspace');
$role = (string) ($_SESSION['role'] ?? 'user');
$staff = is_staff();

$allowedCategories = ['Network & VPN', 'Hardware & Devices', 'Software & SaaS', 'Access & SSO', 'Billing & Ops', 'Other'];
$allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];
$allowedProducts = ['Core Platform', 'Cloud VPN', 'SSO & Identity', 'Billing & API', 'Workstation Fleet', 'Other'];

$slaHoursMap = [
    'Critical' => 2,
    'High'     => 4,
    'Medium'   => 24,
    'Low'      => 48,
];

$errors = [];
$flashSuccess = isset($_GET['created']) ? 'Incident ticket created and SLA timer started.' : '';
if (isset($_GET['deleted'])) {
    $flashSuccess = 'Ticket removed from queue.';
}

$old = [
    'title'        => '',
    'product_area' => 'Core Platform',
    'category'     => 'Software & SaaS',
    'priority'     => 'Medium',
    'location'     => '',
    'description'  => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token expired. Please try submitting again.';
    }

    $old['title'] = trim((string) ($_POST['title'] ?? ''));
    $old['product_area'] = trim((string) ($_POST['product_area'] ?? 'Core Platform'));
    $old['category'] = trim((string) ($_POST['category'] ?? 'Other'));
    $old['priority'] = trim((string) ($_POST['priority'] ?? 'Medium'));
    $old['location'] = trim((string) ($_POST['location'] ?? ''));
    $old['description'] = trim((string) ($_POST['description'] ?? ''));

    if (mb_strlen($old['title']) < 5 || mb_strlen($old['title']) > 150) {
        $errors[] = 'Title must be between 5 and 150 characters.';
    }
    if (!in_array($old['product_area'], $allowedProducts, true)) {
        $errors[] = 'Invalid product area.';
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
        $code = 'INC-' . (int) ($nextIdRow['next_num'] ?? random_int(1001, 9999));
        $slaHours = $slaHoursMap[$old['priority']] ?? 24;
        $slaDueAt = (new DateTimeImmutable())->modify("+{$slaHours} hours")->format('Y-m-d H:i:s');

        $stmt = $pdo->prepare(
            'INSERT INTO tickets (ticket_code, user_id, product_area, title, category, priority, description, location, status, sla_due_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $code,
            $userId,
            $old['product_area'],
            $old['title'],
            $old['category'],
            $old['priority'],
            $old['description'],
            $old['location'] !== '' ? $old['location'] : null,
            'Open',
            $slaDueAt,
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
  <title>Workspace — ResolveAI Service Desk</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/validate.js" defer></script>
  <script src="js/chart.js" defer></script>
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
        <a href="about.html">Security &amp; SLA</a>
        <button type="button" id="themeToggle" class="btn btn-outline btn-sm">Dark Mode</button>
        <a href="logout.php" class="btn btn-outline btn-sm">Sign Out (<?= e($fullName) ?>)</a>
      </div>
    </nav>
  </header>

  <main class="container">
    <section class="section">
      <div class="section-header">
        <div>
          <h1><?= $staff ? 'Global Service Desk Queue' : e($companyName) . ' Support Portal' ?></h1>
          <p class="muted-text">
            Signed in as <strong><?= e($fullName) ?></strong> (<?= e($companyName) ?>)
            <span class="badge <?= $role === 'admin' ? 'badge-critical' : ($role === 'agent' ? 'badge-high' : 'badge-low') ?>"><?= e(strtoupper($role)) ?></span>
          </p>
        </div>
        <a href="php/export_csv.php" class="btn btn-outline btn-sm">Export Queue CSV</a>
      </div>
      <?php if ($flashSuccess !== ''): ?>
        <div class="alert alert-success"><?= e($flashSuccess) ?></div>
      <?php endif; ?>
    </section>

    <section class="kpi-grid" aria-label="Live Queue KPIs">
      <div class="kpi-card">
        <div class="kpi-label">Total Tickets</div>
        <div class="kpi-value" id="kpiTotal">—</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Open</div>
        <div class="kpi-value" id="kpiOpen">—</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">In Progress</div>
        <div class="kpi-value" id="kpiProgress">—</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Resolved</div>
        <div class="kpi-value" id="kpiResolved">—</div>
      </div>
    </section>

    <section class="section two-col">
      <div class="card">
        <h2>New Support Incident</h2>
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
            <label for="ticketTitle">Incident Title</label>
            <input type="text" id="ticketTitle" name="title" value="<?= e($old['title']) ?>" placeholder="e.g. Production SSO SAML login failing for EU team" required>
          </div>
          <div class="cards">
            <div class="form-group">
              <label for="productArea">Product / Service Area</label>
              <select id="productArea" name="product_area">
                <?php foreach ($allowedProducts as $prod): ?>
                  <option value="<?= e($prod) ?>" <?= $old['product_area'] === $prod ? 'selected' : '' ?>><?= e($prod) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="ticketCategory">Category</label>
              <select id="ticketCategory" name="category">
                <?php foreach ($allowedCategories as $cat): ?>
                  <option value="<?= e($cat) ?>" <?= $old['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="ticketPriority">Severity / Priority</label>
              <select id="ticketPriority" name="priority">
                <?php foreach ($allowedPriorities as $prio): ?>
                  <option value="<?= e($prio) ?>" <?= $old['priority'] === $prio ? 'selected' : '' ?>><?= e($prio) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label for="locationInput">Office / Site Location (Optional)</label>
            <div class="filter-bar">
              <input type="text" id="locationInput" name="location" value="<?= e($old['location']) ?>" placeholder="HQ Floor 4 or click Attach">
              <button type="button" id="locateBtn" class="btn btn-outline btn-sm">Attach Current Location</button>
            </div>
            <p id="geoStatus" class="muted-text" aria-live="polite"></p>
          </div>
          <div class="form-group">
            <label for="ticketDesc">Detailed Description</label>
            <textarea id="ticketDesc" name="description" rows="3" placeholder="Include steps to reproduce, error codes, and impact scope..." required><?= e($old['description']) ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Submit Incident</button>
        </form>
      </div>

      <div class="card">
        <h2>Queue Health Analytics</h2>
        <p class="muted-text">Live status distribution across active tickets.</p>
        <canvas id="statusChart" width="420" height="220" data-remote="true" aria-label="Ticket status analytics"></canvas>

        <hr>
        <h2>DeepSeek AI Triage Assistant <span class="badge badge-resolved"><span class="live-dot"></span> Online</span></h2>
        <p class="muted-text">Run instant Level-1 diagnostics and auto-fill Category, Product Area, and Severity.</p>
        <div class="form-group">
          <label for="aiPrompt">Describe Issue</label>
          <textarea id="aiPrompt" rows="2" placeholder="e.g. Production VPN tunnels are dropping for all remote engineers..."></textarea>
        </div>
        <button type="button" id="aiAskBtn" class="btn btn-primary btn-sm">Analyze with DeepSeek AI</button>
        <div id="aiResponseBox" class="ai-box" hidden>
          <p id="aiReplyText"></p>
          <p class="muted-text">
            Suggested:
            <span id="aiProdBadge" class="badge badge-low"></span>
            <span id="aiCatBadge" class="badge badge-low"></span>
            <span id="aiPrioBadge" class="badge badge-medium"></span>
            <span id="aiSourceTag" class="muted-text"></span>
          </p>
          <button type="button" id="aiApplyBtn" class="btn btn-outline btn-sm">Apply Triage to Incident Form</button>
        </div>
      </div>
    </section>

    <section class="section" id="ticketBoard" data-source="php/api_tickets.php" data-clickable="true">
      <h2><?= $staff ? 'All Active &amp; Historical Tickets' : 'Your Organization Tickets' ?></h2>
      <div class="card">
        <div class="filter-bar">
          <input type="search" id="ticketSearch" placeholder="Search ticket ID, title, product, company or site..." aria-label="Search tickets">
          <select id="statusFilter" aria-label="Filter by status">
            <option value="">All Statuses</option>
            <option value="Open">Open</option>
            <option value="In Progress">In Progress</option>
            <option value="Waiting on Customer">Waiting on Customer</option>
            <option value="Resolved">Resolved</option>
          </select>
          <select id="priorityFilter" aria-label="Filter by priority">
            <option value="">All Priorities</option>
            <option value="Critical">Critical</option>
            <option value="High">High</option>
            <option value="Medium">Medium</option>
            <option value="Low">Low</option>
          </select>
          <select id="categoryFilter" aria-label="Filter by category">
            <option value="">All Categories</option>
            <?php foreach ($allowedCategories as $cat): ?>
              <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <p id="ticketCount" class="muted-text"></p>
        <div id="ticketList" class="ticket-list"></div>
      </div>
    </section>
  </main>

  <footer>
    <p>&copy; 2026 ResolveAI Inc. · Enterprise AI Service Desk Platform</p>
  </footer>
</body>
</html>
