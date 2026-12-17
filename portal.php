<?php
/**
 * ResolveAI — View 3: Branded End-Customer Support Portal
 * Shows how a business's customers use the AI chatbot and ticket system.
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';

start_secure_session();

$allWorkspaces = $pdo->query('SELECT id, name, slug, product_name, brand_color, is_active FROM workspaces WHERE is_active = 1 ORDER BY id ASC')->fetchAll();

$requestedSlug = trim((string) ($_GET['workspace'] ?? ($_SESSION['workspace_slug'] ?? 'acme-cloud')));
$wsStmt = $pdo->prepare('SELECT * FROM workspaces WHERE slug = ? LIMIT 1');
$wsStmt->execute([$requestedSlug]);
$workspace = $wsStmt->fetch();

if (!$workspace && $allWorkspaces) {
    $wsStmt->execute([$allWorkspaces[0]['slug']]);
    $workspace = $wsStmt->fetch();
}

if (!$workspace) {
    http_response_code(404);
    exit('No active support workspace found. Import resolveai.sql first.');
}

$workspaceId = (int) $workspace['id'];
$workspaceSlug = (string) $workspace['slug'];
$brandColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $workspace['brand_color']) ? (string) $workspace['brand_color'] : '#4f46e5';

$loggedInCustomer = is_customer() && (int) ($_SESSION['workspace_id'] ?? 0) === $workspaceId;
$userId = (int) ($_SESSION['user_id'] ?? 0);

$errors = [];
$flash = isset($_GET['created']) ? 'Your support ticket has been submitted! Our team has been notified.' : '';
if (isset($_GET['deleted'])) {
    $flash = 'Ticket removed.';
}

$allowedCategories = ['Network & VPN', 'Hardware & Devices', 'Software & SaaS', 'Access & SSO', 'Billing & Ops', 'Other'];
$allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];
$slaHoursMap = ['Critical' => 2, 'High' => 4, 'Medium' => 24, 'Low' => 48];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token expired. Refresh and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'customer_auth') {
            $mode = (string) ($_POST['auth_mode'] ?? 'login');
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
                $errors[] = 'Enter a valid email and password.';
            } elseif ($mode === 'register') {
                $fullName = trim((string) ($_POST['full_name'] ?? ''));
                if (mb_strlen($fullName) < 2) {
                    $errors[] = 'Please enter your name.';
                }
                if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
                    $errors[] = 'Password must be 8+ characters with at least one letter and one number.';
                }
                if (!$errors) {
                    $dup = $pdo->prepare('SELECT id FROM users WHERE email = ?');
                    $dup->execute([$email]);
                    if ($dup->fetch()) {
                        $errors[] = 'An account with this email already exists. Try signing in.';
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $ins = $pdo->prepare(
                            'INSERT INTO users (workspace_id, full_name, job_title, department, email, phone, password_hash, role)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                        );
                        $ins->execute([$workspaceId, $fullName, 'Customer', 'External', $email, '', $hash, 'customer']);
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = (int) $pdo->lastInsertId();
                        $_SESSION['full_name'] = $fullName;
                        $_SESSION['workspace_id'] = $workspaceId;
                        $_SESSION['workspace_slug'] = $workspaceSlug;
                        $_SESSION['role'] = 'customer';
                        header('Location: portal.php?workspace=' . urlencode($workspaceSlug));
                        exit;
                    }
                }
            } else {
                $uStmt = $pdo->prepare("SELECT id, workspace_id, full_name, password_hash, role FROM users WHERE email = ?");
                $uStmt->execute([$email]);
                $user = $uStmt->fetch();
                if (
                    $user
                    && $user['role'] === 'customer'
                    && (int) $user['workspace_id'] === $workspaceId
                    && password_verify($password, (string) $user['password_hash'])
                ) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['full_name'] = (string) $user['full_name'];
                    $_SESSION['workspace_id'] = $workspaceId;
                    $_SESSION['workspace_slug'] = $workspaceSlug;
                    $_SESSION['role'] = 'customer';
                    header('Location: portal.php?workspace=' . urlencode($workspaceSlug));
                    exit;
                }
                $errors[] = 'Invalid customer credentials for ' . $workspace['name'] . '.';
            }
        } elseif ($action === 'submit_customer_ticket') {
            if (!$loggedInCustomer) {
                $errors[] = 'Please sign in as a customer of ' . $workspace['name'] . ' to submit a ticket.';
            } else {
                $title = trim((string) ($_POST['title'] ?? ''));
                $category = trim((string) ($_POST['category'] ?? 'Other'));
                $priority = trim((string) ($_POST['priority'] ?? 'Medium'));
                $location = trim((string) ($_POST['location'] ?? ''));
                $desc = trim((string) ($_POST['description'] ?? ''));

                if (mb_strlen($title) < 5 || mb_strlen($title) > 150) {
                    $errors[] = 'Subject must be 5–150 characters.';
                }
                if (!in_array($category, $allowedCategories, true)) {
                    $errors[] = 'Invalid category.';
                }
                if (!in_array($priority, $allowedPriorities, true)) {
                    $errors[] = 'Invalid priority.';
                }
                if (mb_strlen($desc) < 15) {
                    $errors[] = 'Please describe your issue in at least 15 characters.';
                }

                if (!$errors) {
                    $nextIdRow = $pdo->query('SELECT COALESCE(MAX(id), 0) + 1001 AS next_num FROM tickets')->fetch();
                    $code = 'INC-' . (int) ($nextIdRow['next_num'] ?? random_int(1001, 9999));
                    $slaHours = $slaHoursMap[$priority] ?? 24;
                    $slaDueAt = (new DateTimeImmutable())->modify("+{$slaHours} hours")->format('Y-m-d H:i:s');

                    $ins = $pdo->prepare(
                        'INSERT INTO tickets (workspace_id, ticket_code, customer_id, product_area, title, category, priority, description, location, status, sla_due_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $ins->execute([
                        $workspaceId,
                        $code,
                        $userId,
                        (string) $workspace['product_name'],
                        $title,
                        $category,
                        $priority,
                        $desc,
                        $location !== '' ? $location : null,
                        'Open',
                        $slaDueAt,
                    ]);
                    header('Location: portal.php?workspace=' . urlencode($workspaceSlug) . '&created=1');
                    exit;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($workspace['name']) ?> Support Portal — Powered by ResolveAI</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    :root { --portal-accent: <?= e($brandColor) ?>; }
  </style>
  <script src="js/validate.js" defer></script>
  <script src="js/app.js" defer></script>
  <script src="js/portal.js" defer></script>
</head>
<body>
  <header>
    <nav aria-label="Customer Portal Navigation">
      <a href="portal.php?workspace=<?= e(urlencode($workspaceSlug)) ?>" class="brand">
        <img src="assets/logo.png" alt="ResolveAI logo" width="36" height="36">
        <span><?= e($workspace['name']) ?></span>
        <span class="brand-tag" style="background: rgba(79,70,229,0.12); color: var(--portal-accent);">Customer Portal</span>
      </a>
      <div class="nav-links">
        <?php if (is_platform_admin()): ?>
          <a href="admin.php">&larr; Platform Admin</a>
        <?php elseif (is_business_manager()): ?>
          <a href="dashboard.php">&larr; Business Console</a>
        <?php else: ?>
          <a href="index.html">ResolveAI Home</a>
        <?php endif; ?>
        <a href="help.html">Knowledge Base</a>
        <button type="button" id="themeToggle" class="btn btn-outline btn-sm">Dark Mode</button>
        <?php if (!empty($_SESSION['user_id'])): ?>
          <a href="logout.php" class="btn btn-outline btn-sm">Sign Out</a>
        <?php else: ?>
          <a href="login.php" class="btn btn-outline btn-sm">Staff / Manager Login</a>
        <?php endif; ?>
      </div>
    </nav>
  </header>

  <main class="container">
    <section class="portal-banner" style="border-left: 5px solid var(--portal-accent);">
      <div class="section-header">
        <div>
          <span class="badge badge-low">View 3 of 3 · End-Customer Experience</span>
          <h1><?= e($workspace['product_name']) ?> Help Center</h1>
          <p class="muted-text"><?= e($workspace['welcome_message']) ?></p>
        </div>
        <?php if (count($allWorkspaces) > 1): ?>
          <form method="get" action="portal.php" class="badge-group">
            <label for="wsSwitcher" class="muted-text">Preview Business:</label>
            <select id="wsSwitcher" name="workspace" onchange="this.form.submit()">
              <?php foreach ($allWorkspaces as $wsOpt): ?>
                <option value="<?= e($wsOpt['slug']) ?>" <?= $wsOpt['slug'] === $workspaceSlug ? 'selected' : '' ?>>
                  <?= e($wsOpt['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>
        <?php endif; ?>
      </div>
    </section>

    <?php if ($flash !== ''): ?>
      <div class="alert alert-success"><?= e($flash) ?></div>
    <?php endif; ?>
    <?php if ($errors): ?>
      <div class="alert alert-error">
        <ul>
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <section class="section two-col">
      <!-- Live Customer AI Support Chatbot -->
      <div class="card">
        <h2>AI Support Chatbot <span class="badge badge-resolved"><span class="live-dot"></span> Instant Help</span></h2>
        <p class="muted-text">Chat with <?= e($workspace['name']) ?>'s DeepSeek AI assistant first. Escalate to a ticket anytime.</p>

        <div id="portalChatWindow" class="chat-window" data-workspace-id="<?= (int) $workspaceId ?>" aria-live="polite">
          <div class="chat-msg chat-bot">
            <strong><?= e($workspace['name']) ?> AI:</strong> <?= e($workspace['welcome_message']) ?>
          </div>
        </div>

        <form id="portalChatForm" class="filter-bar">
          <input type="text" id="portalChatInput" placeholder="Ask a question about <?= e($workspace['product_name']) ?>..." required>
          <button type="submit" id="portalChatSend" class="btn btn-primary btn-sm" style="background-color: var(--portal-accent);">Send</button>
        </form>

        <div id="portalChatActions" class="hero-actions" hidden>
          <button type="button" id="portalDeflectBtn" class="btn btn-outline btn-sm">This solved my issue</button>
          <button type="button" id="portalEscalateBtn" class="btn btn-primary btn-sm" style="background-color: var(--portal-accent);">Escalate to Support Ticket</button>
        </div>
        <p id="portalChatFeedback" class="muted-text"></p>
      </div>

      <!-- Customer Sign-In / Raise Ticket -->
      <div class="card">
        <?php if ($loggedInCustomer): ?>
          <h2>Submit Ticket to <?= e($workspace['name']) ?></h2>
          <p class="muted-text">Signed in as <strong><?= e((string) $_SESSION['full_name']) ?></strong>. Your ticket routes directly to <?= e($workspace['name']) ?>'s support team.</p>
          <div id="ticketErrors" class="alert alert-error" hidden></div>
          <form id="ticketForm" action="portal.php?workspace=<?= e(urlencode($workspaceSlug)) ?>" method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="submit_customer_ticket">
            <div class="form-group">
              <label for="ticketTitle">Subject</label>
              <input type="text" id="ticketTitle" name="title" placeholder="Brief summary of your issue" required>
            </div>
            <div class="cards">
              <div class="form-group">
                <label for="ticketCategory">Category</label>
                <select id="ticketCategory" name="category">
                  <?php foreach ($allowedCategories as $cat): ?>
                    <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="ticketPriority">Urgency</label>
                <select id="ticketPriority" name="priority">
                  <?php foreach ($allowedPriorities as $prio): ?>
                    <option value="<?= e($prio) ?>"><?= e($prio) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label for="locationInput">Site / Office (Optional)</label>
              <div class="filter-bar">
                <input type="text" id="locationInput" name="location" placeholder="City, office or click Attach">
                <button type="button" id="locateBtn" class="btn btn-outline btn-sm">Attach Location</button>
              </div>
              <p id="geoStatus" class="muted-text" aria-live="polite"></p>
            </div>
            <div class="form-group">
              <label for="ticketDesc">Details</label>
              <textarea id="ticketDesc" name="description" rows="3" placeholder="Tell us what happened..." required></textarea>
            </div>
            <button type="submit" class="btn btn-primary" style="background-color: var(--portal-accent);">Submit Ticket</button>
          </form>
        <?php else: ?>
          <h2>Customer Portal Sign In</h2>
          <p class="muted-text">
            <?php if (is_manager_or_admin()): ?>
              You are previewing as staff. Sign in as a customer of <strong><?= e($workspace['name']) ?></strong> below to submit and view customer-scoped tickets.
            <?php else: ?>
              Sign in or create a customer account for <strong><?= e($workspace['name']) ?></strong> to raise and track tickets.
            <?php endif; ?>
          </p>
          <form action="portal.php?workspace=<?= e(urlencode($workspaceSlug)) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="customer_auth">
            <div class="form-group">
              <label for="custMode">Action</label>
              <select id="custMode" name="auth_mode">
                <option value="login">Sign In (Existing Customer)</option>
                <option value="register">New Customer Sign Up</option>
              </select>
            </div>
            <div class="form-group" id="custNameGroup" hidden>
              <label for="custName">Your Full Name</label>
              <input type="text" id="custName" name="full_name" placeholder="Dana Brooks">
            </div>
            <div class="form-group">
              <label for="custEmail">Email</label>
              <input type="email" id="custEmail" name="email" placeholder="customer@company.com" required>
            </div>
            <div class="form-group">
              <label for="custPass">Password</label>
              <input type="password" id="custPass" name="password" placeholder="Min 8 chars, letter + number" required>
            </div>
            <button type="submit" class="btn btn-primary" style="background-color: var(--portal-accent);">Continue to Support</button>
          </form>
        <?php endif; ?>
      </div>
    </section>

    <?php if ($loggedInCustomer): ?>
      <section class="section" id="ticketBoard" data-source="php/api_tickets.php" data-clickable="true">
        <h2>My Support Tickets with <?= e($workspace['name']) ?></h2>
        <div class="card">
          <div class="filter-bar">
            <input type="search" id="ticketSearch" placeholder="Search your tickets..." aria-label="Search tickets">
            <select id="statusFilter" aria-label="Filter by status">
              <option value="">All Statuses</option>
              <option value="Open">Open</option>
              <option value="In Progress">In Progress</option>
              <option value="Waiting on Customer">Waiting on Customer</option>
              <option value="Resolved">Resolved</option>
            </select>
          </div>
          <p id="ticketCount" class="muted-text"></p>
          <div id="ticketList" class="ticket-list"></div>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <footer>
    <p>&copy; 2026 <?= e($workspace['name']) ?> · Powered by ResolveAI</p>
  </footer>
</body>
</html>
