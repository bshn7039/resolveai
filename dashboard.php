<?php
/**
 * ResolveAI — View 2: Business / Product Manager Console
 * Scoped strictly to the manager's own workspace_id.
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';
require_once __DIR__ . '/php/ai_context.php';

require_role(['business_manager']);
ensure_ai_context_schema($pdo);

$userId = (int) $_SESSION['user_id'];
$workspaceId = (int) ($_SESSION['workspace_id'] ?? 0);
$fullName = (string) ($_SESSION['full_name'] ?? 'Manager');

$wsStmt = $pdo->prepare('SELECT * FROM workspaces WHERE id = ?');
$wsStmt->execute([$workspaceId]);
$workspace = $wsStmt->fetch();

if (!$workspace) {
    http_response_code(403);
    exit('No business workspace is linked to this manager account.');
}

$_SESSION['workspace_slug'] = (string) $workspace['slug'];

$allowedCategories = ['Billing', 'Account', 'Product', 'Other'];
$allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];
$slaHoursMap = ['Critical' => 2, 'High' => 4, 'Medium' => 24, 'Low' => 48];

$errors = [];
$flashSuccess = isset($_GET['created']) ? 'Ticket created and routed to your business queue.' : '';
if (isset($_GET['welcome'])) {
    $flashSuccess = 'Workspace ready! Copy your 1-line widget script below or preview your Help Page.';
}
if (isset($_GET['deleted'])) {
    $flashSuccess = 'Ticket removed from your queue.';
}
if (isset($_GET['saved_portal'])) {
    $flashSuccess = 'Customer portal settings updated.';
}

$old = [
    'title'        => '',
    'product_area' => (string) $workspace['product_name'],
    'category'     => 'Product',
    'priority'     => 'Medium',
    'customer_id'  => '',
    'location'     => '',
    'description'  => '',
];

$custStmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE workspace_id = ? AND role = 'customer' ORDER BY full_name ASC");
$custStmt->execute([$workspaceId]);
$customers = $custStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token expired. Please submit again.';
    } else {
        $action = (string) ($_POST['action'] ?? 'create_ticket');

        if ($action === 'update_portal') {
            $productName = trim((string) ($_POST['product_name'] ?? ''));
            $brandColor = trim((string) ($_POST['brand_color'] ?? '#c91845'));
            $welcome = trim((string) ($_POST['welcome_message'] ?? ''));
            $aiContext = trim((string) ($_POST['ai_context'] ?? ''));

            if (mb_strlen($productName) < 2) {
                $errors[] = 'Product name must be at least 2 characters.';
            }
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $brandColor)) {
                $brandColor = '#c91845';
            }
            if (mb_strlen($welcome) < 5) {
                $errors[] = 'Welcome greeting must be at least 5 characters.';
            }

            if (!$errors) {
                $upd = $pdo->prepare('UPDATE workspaces SET product_name = ?, brand_color = ?, welcome_message = ?, ai_context = ? WHERE id = ?');
                $upd->execute([$productName, $brandColor, $welcome, $aiContext !== '' ? $aiContext : null, $workspaceId]);
                header('Location: dashboard.php?saved_portal=1');
                exit;
            }
        } else {
            $old['title'] = trim((string) ($_POST['title'] ?? ''));
            $old['product_area'] = trim((string) ($_POST['product_area'] ?? (string) $workspace['product_name']));
            $old['category'] = trim((string) ($_POST['category'] ?? 'Other'));
            $old['priority'] = trim((string) ($_POST['priority'] ?? 'Medium'));
            $old['customer_id'] = trim((string) ($_POST['customer_id'] ?? ''));
            $old['location'] = trim((string) ($_POST['location'] ?? ''));
            $old['description'] = trim((string) ($_POST['description'] ?? ''));

            if (mb_strlen($old['title']) < 5 || mb_strlen($old['title']) > 150) {
                $errors[] = 'Title must be between 5 and 150 characters.';
            }
            if ($old['product_area'] === '') {
                $old['product_area'] = (string) $workspace['product_name'];
            }
            if (!in_array($old['category'], $allowedCategories, true)) {
                $errors[] = 'Invalid category.';
            }
            if (!in_array($old['priority'], $allowedPriorities, true)) {
                $errors[] = 'Invalid priority.';
            }
            if (mb_strlen($old['description']) < 15) {
                $errors[] = 'Description must be at least 15 characters.';
            }

            // Ensure selected customer belongs to THIS workspace (default to manager if no customer selected)
            $ticketCustomerId = $userId;
            if ($old['customer_id'] !== '' && ctype_digit($old['customer_id'])) {
                $chkCust = $pdo->prepare("SELECT id FROM users WHERE id = ? AND workspace_id = ? AND role = 'customer'");
                $chkCust->execute([(int) $old['customer_id'], $workspaceId]);
                if ($chkCust->fetch()) {
                    $ticketCustomerId = (int) $old['customer_id'];
                }
            }

            if (!$errors) {
                $nextIdRow = $pdo->query('SELECT COALESCE(MAX(id), 0) + 1001 AS next_num FROM tickets')->fetch();
                $code = 'INC-' . (int) ($nextIdRow['next_num'] ?? random_int(1001, 9999));
                $slaHours = $slaHoursMap[$old['priority']] ?? 24;
                $slaDueAt = (new DateTimeImmutable())->modify("+{$slaHours} hours")->format('Y-m-d H:i:s');

                $stmt = $pdo->prepare(
                    'INSERT INTO tickets (workspace_id, ticket_code, customer_id, assigned_to, product_area, title, category, priority, description, location, status, sla_due_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $workspaceId,
                    $code,
                    $ticketCustomerId,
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
    }
}

$portalUrl = 'portal.php?workspace=' . urlencode((string) $workspace['slug']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($workspace['name']) ?> Manager Console — ResolveAI</title>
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
        <span class="brand-tag">Business Console</span>
      </a>
      <div class="nav-links">
        <a href="dashboard.php">Tickets</a>
        <a href="<?= e($portalUrl) ?>">Help Page</a>
        <button type="button" id="themeToggle" class="btn btn-ghost btn-sm" aria-label="Toggle color theme">Dark</button>
        <a href="logout.php" class="btn btn-outline btn-sm">Sign Out (<?= e($fullName) ?>)</a>
      </div>
    </nav>
  </header>

  <main class="container">
    <section class="section">
      <div class="section-header">
        <div>
          <h1><?= e($workspace['name']) ?> Support Desk</h1>
          <p class="muted-text">Product: <strong><?= e($workspace['product_name']) ?></strong></p>
        </div>
        <div class="badge-group">
          <a href="<?= e($portalUrl) ?>" class="btn btn-primary btn-sm">Open Help Page &rarr;</a>
          <a href="php/export_csv.php" class="btn btn-outline btn-sm">Export CSV</a>
        </div>
      </div>

      <?php if ($flashSuccess !== ''): ?>
        <div class="alert alert-success"><?= e($flashSuccess) ?></div>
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
    </section>

    <section class="kpi-grid" aria-label="Business Queue KPIs">
      <div class="kpi-card">
        <div class="kpi-label">Business Tickets</div>
        <div class="kpi-value" id="kpiTotal">—</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Open</div>
        <div class="kpi-value" id="kpiOpen">—</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">In Progress / Waiting</div>
        <div class="kpi-value" id="kpiProgress">—</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">AI Chatbot Deflections</div>
        <div class="kpi-value"><?= (int) $workspace['deflections_count'] ?></div>
      </div>
    </section>

    <section class="section two-col">
      <div class="card">
        <h2>Log Customer Ticket</h2>
        <div id="ticketErrors" class="alert alert-error" hidden></div>
        <form id="ticketForm" action="dashboard.php" method="post" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="create_ticket">
          <div class="form-group">
            <label for="ticketTitle">Incident Title</label>
            <input type="text" id="ticketTitle" name="title" value="<?= e($old['title']) ?>" placeholder="e.g. Cannot sign in after a password reset" required>
          </div>
          <div class="cards">
            <div class="form-group">
              <label for="customerSelect">Customer</label>
              <select id="customerSelect" name="customer_id">
                <option value="">Internal / Walk-up</option>
                <?php foreach ($customers as $cust): ?>
                  <option value="<?= (int) $cust['id'] ?>" <?= $old['customer_id'] === (string) $cust['id'] ? 'selected' : '' ?>>
                    <?= e($cust['full_name']) ?> (<?= e($cust['email']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="productArea">Product Area</label>
              <input type="text" id="productArea" name="product_area" value="<?= e($old['product_area']) ?>" placeholder="Product module">
            </div>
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
              <label for="ticketPriority">Severity</label>
              <select id="ticketPriority" name="priority">
                <?php foreach ($allowedPriorities as $prio): ?>
                  <option value="<?= e($prio) ?>" <?= $old['priority'] === $prio ? 'selected' : '' ?>><?= e($prio) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label for="locationInput">Site / Region (Optional)</label>
            <div class="filter-bar">
              <input type="text" id="locationInput" name="location" value="<?= e($old['location']) ?>" placeholder="Office or click Attach">
              <button type="button" id="locateBtn" class="btn btn-outline btn-sm">Attach Location</button>
            </div>
            <p id="geoStatus" class="muted-text" aria-live="polite"></p>
          </div>
          <div class="form-group">
            <label for="ticketDesc">Detailed Description</label>
            <textarea id="ticketDesc" name="description" rows="3" placeholder="Customer symptoms, error codes, impact..." required><?= e($old['description']) ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Create Ticket</button>
        </form>
      </div>

      <div class="card">
        <h2>Integrate on Any Website</h2>
        <p class="muted-text">Paste this 1-line script before <code>&lt;/body&gt;</code> on your product or website to show your AI chatbot &amp; ticket widget:</p>
        <?php
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $basePath = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['PHP_SELF'] ?? '/dashboard.php'))), '/');
        $widgetScriptUrl = "{$scheme}://{$host}{$basePath}/widget.js";
        ?>
        <div class="filter-bar">
          <input type="text" id="embedSnippet" readonly value='&lt;script src="<?= e($widgetScriptUrl) ?>" data-workspace="<?= e($workspace['slug']) ?>"&gt;&lt;/script&gt;'>
          <button type="button" id="copyEmbedBtn" class="btn btn-outline btn-sm" onclick="navigator.clipboard?.writeText(document.getElementById('embedSnippet').value); this.textContent='Copied!';">Copy</button>
        </div>
        <p class="muted-text">Standalone Help Page: <a href="<?= e($portalUrl) ?>"><?= e($portalUrl) ?></a></p>

        <hr>
        <h2>Customize Widget &amp; Help Page</h2>
        <form action="dashboard.php" method="post">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="update_portal">
          <div class="cards">
            <div class="form-group">
              <label for="wsProdName">Product Name</label>
              <input type="text" id="wsProdName" name="product_name" value="<?= e($workspace['product_name']) ?>" required>
            </div>
            <div class="form-group">
              <label for="wsBrandColor">Portal Accent Color</label>
              <input type="text" id="wsBrandColor" name="brand_color" value="<?= e($workspace['brand_color']) ?>" required>
            </div>
          </div>
          <div class="form-group">
            <label for="wsWelcome">Customer Chatbot Greeting</label>
            <input type="text" id="wsWelcome" name="welcome_message" value="<?= e($workspace['welcome_message']) ?>" required>
          </div>
          <div class="form-group">
            <label for="wsAiContext">Company AI Context &amp; Common Issues</label>
            <textarea id="wsAiContext" name="ai_context" rows="5" placeholder="Describe what your company does, common issues customers hit, step-by-step fixes, refund/SLA rules, and support hours..."><?= e((string) ($workspace['ai_context'] ?? '')) ?></textarea>
            <p class="muted-text" style="margin:6px 0 0; font-size:0.82rem;">Layer 2 context: your AI chatbot uses this alongside ResolveAI's global guidelines to guide customers and fill ticket forms accurately.</p>
          </div>
          <button type="submit" class="btn btn-primary btn-sm">Save Portal &amp; AI Context</button>
        </form>

        <hr>
        <h2>Queue Analytics</h2>
        <canvas id="statusChart" width="420" height="200" data-remote="true" aria-label="Business ticket status chart"></canvas>
      </div>
    </section>

    <section class="section" id="ticketBoard" data-source="php/api_tickets.php" data-clickable="true">
      <h2><?= e($workspace['name']) ?> Customer Tickets</h2>
      <div class="card">
        <div class="filter-bar">
          <input type="search" id="ticketSearch" placeholder="Search ticket ID, customer, title or product..." aria-label="Search tickets">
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
    <p>&copy; 2026 ResolveAI Inc. · Business Manager Console</p>
  </footer>
</body>
</html>
