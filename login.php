<?php
/**
 * ResolveAI — Unified 3-Role Sign-In (Platform Admin, Business Manager, End-Customer)
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';

start_secure_session();
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . home_for_role());
    exit;
}

$error = '';
$emailValue = '';
$registered = isset($_GET['registered']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Security token expired. Please try signing in again.';
    } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email and password.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT u.id, u.workspace_id, u.full_name, u.password_hash, u.role, w.slug AS workspace_slug
             FROM users u
             LEFT JOIN workspaces w ON w.id = u.workspace_id
             WHERE u.email = ?'
        );
        $stmt->execute([$emailValue]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, (string) $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['workspace_id'] = $user['workspace_id'] !== null ? (int) $user['workspace_id'] : null;
            $_SESSION['workspace_slug'] = (string) ($user['workspace_slug'] ?? '');
            $_SESSION['full_name'] = (string) $user['full_name'];
            $_SESSION['role'] = (string) $user['role'];
            header('Location: ' . home_for_role());
            exit;
        }
        $error = 'Incorrect email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — ResolveAI Service Desk</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/validate.js" defer></script>
</head>
<body>
  <header>
    <nav aria-label="Main Navigation">
      <a href="index.html" class="brand">
        <img src="assets/logo.png" alt="ResolveAI logo" width="36" height="36">
        <span>ResolveAI</span>
        <span class="brand-tag">Service Desk</span>
      </a>
      <div class="nav-links">
        <a href="index.html">Product</a>
        <a href="portal.php?workspace=acme-cloud">Live Customer Portal</a>
        <a href="about.html">Security &amp; SLA</a>
        <a href="login.php">Sign In</a>
        <a href="register.php" class="btn btn-primary btn-sm">Start Business Workspace</a>
        <button type="button" id="themeToggle" class="btn btn-outline btn-sm">Dark Mode</button>
      </div>
    </nav>
  </header>

  <main class="container">
    <section class="auth-card">
      <h1>Sign In to ResolveAI</h1>
      <p class="muted-text">Automatically routes you to your Platform Admin, Business Manager, or Customer Portal view.</p>

      <?php if ($registered): ?>
        <div class="alert alert-success">Business workspace created! Sign in to manage your queue &amp; customer portal.</div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div id="loginErrors" class="alert alert-error"><?= e($error) ?></div>
      <?php else: ?>
        <div id="loginErrors" class="alert alert-error" hidden></div>
      <?php endif; ?>

      <form id="loginForm" action="login.php" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label for="loginEmail">Email</label>
          <input type="email" id="loginEmail" name="email" value="<?= e($emailValue) ?>" placeholder="you@company.com" required>
        </div>
        <div class="form-group">
          <label for="loginPassword">Password</label>
          <input type="password" id="loginPassword" name="password" placeholder="Enter your password" required>
        </div>
        <button type="submit" class="btn btn-primary">Sign In</button>
      </form>
      <p class="auth-switch">Want ResolveAI for your product? <a href="register.php">Create a Business Workspace</a></p>
    </section>

    <section class="section">
      <div class="cards">
        <article class="card">
          <h3>View 1: ResolveAI Platform Admin</h3>
          <p class="muted-text">Sees all businesses, global SLA health &amp; cross-tenant tickets.</p>
          <p><code>admin@resolveai.io</code> / <code>Admin@123</code></p>
        </article>
        <article class="card">
          <h3>View 2: Business Manager</h3>
          <p class="muted-text">Sees only their own product's tickets &amp; customer portal settings.</p>
          <p><code>alex@acme-cloud.com</code> / <code>Manager@123</code><br><code>priya@fintechops.io</code> / <code>Manager@123</code></p>
        </article>
        <article class="card">
          <h3>View 3: End-Customer Portal</h3>
          <p class="muted-text">AI support chatbot + personal ticket tracker for a business's customers.</p>
          <p><code>dana@client-acme.com</code> / <code>Customer@123</code></p>
          <a href="portal.php?workspace=acme-cloud" class="btn btn-outline btn-sm">Open Acme Customer Portal</a>
        </article>
      </div>
    </section>
  </main>

  <footer>
    <p>&copy; 2026 ResolveAI Inc. · Enterprise AI Service Desk Platform</p>
  </footer>
</body>
</html>
