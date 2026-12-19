<?php
/**
 * ResolveAI — View 1: ResolveAI Platform Admin Console (Sees ALL Businesses & Tickets)
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';
require_once __DIR__ . '/php/ai_context.php';

require_role(['platform_admin']);
ensure_ai_context_schema($pdo);

$fullName = (string) ($_SESSION['full_name'] ?? 'Platform Admin');
$errors = [];
$flash = '';

$allowedPlans = ['Growth', 'Business AI', 'Enterprise'];
$allowedCategories = ['Billing', 'Account', 'Product', 'Other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token expired. Refresh and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'update_global_ai_context') {
            $ctx = trim((string) ($_POST['global_ai_context'] ?? ''));
            if (mb_strlen($ctx) < 10) {
                $errors[] = 'Global AI context should be at least 10 characters.';
            } else {
                set_global_ai_context($pdo, $ctx);
                $flash = 'Global AI context updated across all workspaces.';
            }
        } elseif ($action === 'toggle_workspace') {
            $wsId = filter_input(INPUT_POST, 'workspace_id', FILTER_VALIDATE_INT);
            if ($wsId) {
                $stmt = $pdo->prepare('UPDATE workspaces SET is_active = 1 - is_active WHERE id = ?');
                $stmt->execute([$wsId]);
                $flash = 'Workspace status updated.';
            }
        } elseif ($action === 'create_workspace') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $product = trim((string) ($_POST['product_name'] ?? ''));
            $slugRaw = strtolower(trim((string) ($_POST['slug'] ?? '')));
            $slug = preg_replace('/[^a-z0-9-]+/', '-', $slugRaw);
            $slug = trim((string) $slug, '-');
            $plan = trim((string) ($_POST['plan'] ?? 'Business AI'));
            $color = trim((string) ($_POST['brand_color'] ?? '#4f46e5'));

            if (mb_strlen($name) < 2) {
                $errors[] = 'Business name is required.';
            }
            if (mb_strlen($product) < 2) {
                $errors[] = 'Product name is required.';
            }
            if (!preg_match('/^[a-z0-9-]{2,50}$/', $slug)) {
                $errors[] = 'Slug must be 2–50 lowercase letters, numbers, or hyphens.';
            }
            if (!in_array($plan, $allowedPlans, true)) {
                $errors[] = 'Invalid plan selected.';
            }
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
                $color = '#4f46e5';
            }

            if (!$errors) {
                $dup = $pdo->prepare('SELECT id FROM workspaces WHERE slug = ?');
                $dup->execute([$slug]);
                if ($dup->fetch()) {
                    $errors[] = 'That workspace slug is already taken.';
                } else {
                    $ins = $pdo->prepare(
                        'INSERT INTO workspaces (name, slug, product_name, plan, brand_color, welcome_message)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $ins->execute([
                        $name,
                        $slug,
                        $product,
                        $plan,
                        $color,
                        "Welcome to {$product} Support! Ask our AI assistant or open a ticket.",
                    ]);
                    $flash = "Provisioned new workspace: {$name} ({$slug}).";
                }
            }
        }
    }
}

$workspaces = $pdo->query(
    'SELECT w.*,
            COUNT(DISTINCT t.id) AS total_tickets,
            SUM(CASE WHEN t.status <> "Resolved" THEN 1 ELSE 0 END) AS active_tickets,
            COUNT(DISTINCT u.id) AS total_users
     FROM workspaces w
     LEFT JOIN tickets t ON t.workspace_id = w.id
     LEFT JOIN users u ON u.workspace_id = w.id
     GROUP BY w.id
     ORDER BY w.created_at DESC, w.id ASC'
)->fetchAll();

$totalBusinesses = count($workspaces);
$activeBusinesses = count(array_filter($workspaces, fn($w) => (int) $w['is_active'] === 1));
$totalDeflections = array_sum(array_map(fn($w) => (int) $w['deflections_count'], $workspaces));
$firstActiveSlug = '';
foreach ($workspaces as $w) {
    if ((int) $w['is_active'] === 1) {
        $firstActiveSlug = (string) $w['slug'];
        break;
    }
}
$samplePortalUrl = $firstActiveSlug !== '' ? 'portal.php?workspace=' . urlencode($firstActiveSlug) : 'portal.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Platform Admin Console — ResolveAI</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/validate.js" defer></script>
  <script src="js/chart.js" defer></script>
  <script src="js/app.js" defer></script>
</head>
<body>
  <header>
    <nav aria-label="Main Navigation">
      <a href="admin.php" class="brand">
        <img src="assets/logo.png" alt="ResolveAI logo" width="36" height="36">
        <span>ResolveAI</span>
        <span class="brand-tag">Platform Admin</span>
      </a>
      <div class="nav-links">
        <a href="admin.php">Workspaces</a>
        <a href="<?= e($samplePortalUrl) ?>">Help Page</a>
        <a href="index.html">Home</a>
        <button type="button" id="themeToggle" class="btn btn-ghost btn-sm" aria-label="Toggle color theme">Dark</button>
        <a href="logout.php" class="btn btn-outline btn-sm">Sign Out (<?= e($fullName) ?>)</a>
      </div>
    </nav>
  </header>

  <main class="container">
    <section class="section">
      <div class="section-header">
        <div>
          <h1>ResolveAI Admin</h1>
          <p class="muted-text">All companies, support widgets, and customer tickets across the platform.</p>
        </div>
        <a href="php/export_csv.php" class="btn btn-outline btn-sm">Export Global CSV</a>
      </div>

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
    </section>

    <section class="kpi-grid" aria-label="Platform Global KPIs">
      <div class="kpi-card">
        <div class="kpi-label">Active Businesses</div>
        <div class="kpi-value"><?= (int) $activeBusinesses ?></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Global Tickets</div>
        <div class="kpi-value" id="kpiTotal">—</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Open / Active</div>
        <div class="kpi-value" id="kpiOpen">—</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">AI Deflections</div>
        <div class="kpi-value"><?= (int) $totalDeflections ?></div>
      </div>
    </section>

    <section class="section two-col">
      <div class="card">
        <h2>Provision Business Workspace</h2>
        <p class="muted-text">Onboard a new company &amp; generate their branded end-customer support portal.</p>
        <form action="admin.php" method="post">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="create_workspace">
          <div class="cards">
            <div class="form-group">
              <label for="wsName">Business Name</label>
              <input type="text" id="wsName" name="name" placeholder="Pulse Commerce Ltd." required>
            </div>
            <div class="form-group">
              <label for="wsProduct">Product Supported</label>
              <input type="text" id="wsProduct" name="product_name" placeholder="PulseCart Checkout API" required>
            </div>
          </div>
          <div class="cards">
            <div class="form-group">
              <label for="wsSlug">Portal Slug</label>
              <input type="text" id="wsSlug" name="slug" placeholder="pulse-commerce" required>
            </div>
            <div class="form-group">
              <label for="wsPlan">Plan</label>
              <select id="wsPlan" name="plan">
                <?php foreach ($allowedPlans as $p): ?>
                  <option value="<?= e($p) ?>"><?= e($p) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="wsColor">Brand Accent</label>
              <input type="text" id="wsColor" name="brand_color" value="#4f46e5" placeholder="#4f46e5">
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-sm">Create Workspace</button>
        </form>
      </div>

      <div class="card">
        <h2>Global Ticket Distribution</h2>
        <p class="muted-text">Aggregate status chart across every business on ResolveAI.</p>
        <canvas id="statusChart" width="420" height="220" data-remote="true" aria-label="Global ticket status chart"></canvas>
      </div>
    </section>

    <section class="section card">
      <h2>Global AI Context (All Workspaces)</h2>
      <p class="muted-text">Layer 1 instructions included in every AI chat across ResolveAI. Each company manager adds their own Layer 2 company context on top of this.</p>
      <form action="admin.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="update_global_ai_context">
        <div class="form-group">
          <label for="globalAiContext">General AI Instructions</label>
          <textarea id="globalAiContext" name="global_ai_context" rows="4" required><?= e(get_global_ai_context($pdo)) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Save Global AI Context</button>
      </form>
    </section>

    <section class="section">
      <h2>All Tenant Businesses (<?= (int) $totalBusinesses ?>)</h2>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Business</th>
              <th>Product</th>
              <th>Plan</th>
              <th>Tickets (Active / Total)</th>
              <th>AI Deflections</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($workspaces as $ws): ?>
              <tr>
                <td>
                  <strong><?= e($ws['name']) ?></strong><br>
                  <span class="muted-text">/portal.php?workspace=<?= e($ws['slug']) ?></span>
                </td>
                <td><?= e($ws['product_name']) ?></td>
                <td><span class="badge badge-low"><?= e($ws['plan']) ?></span></td>
                <td><?= (int) ($ws['active_tickets'] ?? 0) ?> / <?= (int) ($ws['total_tickets'] ?? 0) ?></td>
                <td><?= (int) $ws['deflections_count'] ?></td>
                <td>
                  <span class="badge <?= (int) $ws['is_active'] === 1 ? 'badge-resolved' : 'badge-open' ?>">
                    <?= (int) $ws['is_active'] === 1 ? 'Active' : 'Paused' ?>
                  </span>
                </td>
                <td>
                  <div class="badge-group">
                    <a href="portal.php?workspace=<?= e(urlencode($ws['slug'])) ?>" class="btn btn-outline btn-sm">Customer View</a>
                    <form action="admin.php" method="post" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="toggle_workspace">
                      <input type="hidden" name="workspace_id" value="<?= (int) $ws['id'] ?>">
                      <button type="submit" class="btn btn-outline btn-sm">
                        <?= (int) $ws['is_active'] === 1 ? 'Pause' : 'Activate' ?>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="section" id="ticketBoard" data-source="php/api_tickets.php" data-clickable="true">
      <h2>Global Cross-Tenant Incident Queue</h2>
      <div class="card">
        <div class="filter-bar">
          <input type="search" id="ticketSearch" placeholder="Search ticket ID, title, business, customer or site..." aria-label="Search tickets">
          <select id="workspaceFilter" aria-label="Filter by business">
            <option value="">All Businesses</option>
            <?php foreach ($workspaces as $ws): ?>
              <option value="<?= (int) $ws['id'] ?>"><?= e($ws['name']) ?></option>
            <?php endforeach; ?>
          </select>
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
    <p>&copy; 2026 ResolveAI Inc. · Platform Admin Console</p>
  </footer>
</body>
</html>
