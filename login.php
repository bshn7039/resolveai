<?php
/**
 * ResolveAI — Sign In (ResolveAI Admin & Company Managers)
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';

start_secure_session();
if (!empty($_SESSION['user_id']) && is_manager_or_admin()) {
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
        $error = 'Security token expired. Please try again.';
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

        if ($user && in_array($user['role'], ['platform_admin', 'business_manager'], true)
            && password_verify($password, (string) $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['workspace_id'] = $user['workspace_id'] !== null ? (int) $user['workspace_id'] : null;
            $_SESSION['workspace_slug'] = (string) ($user['workspace_slug'] ?? '');
            $_SESSION['full_name'] = (string) $user['full_name'];
            $_SESSION['role'] = (string) $user['role'];
            header('Location: ' . home_for_role());
            exit;
        }
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — ResolveAI</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/validate.js" defer></script>
</head>
<body>
  <header>
    <nav aria-label="Main Navigation">
      <a href="index.html" class="brand">
        <img src="assets/logo.png" alt="ResolveAI" width="32" height="32">
        <span>ResolveAI</span>
      </a>
      <div class="nav-links">
        <a href="portal.php?workspace=acme-cloud">Help Center</a>
        <a href="login.php">Sign In</a>
        <a href="register.php" class="btn btn-primary btn-sm">Get Started</a>
        <button type="button" id="themeToggle" class="btn btn-outline btn-sm">Dark Mode</button>
      </div>
    </nav>
  </header>

  <main class="container">
    <section class="auth-card">
      <h1>Welcome back</h1>
      <p class="muted-text">Sign in to your ResolveAI team workspace.</p>

      <?php if ($registered): ?>
        <div class="alert alert-success">Workspace created. Sign in below to grab your website widget &amp; manage tickets.</div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div id="loginErrors" class="alert alert-error"><?= e($error) ?></div>
      <?php else: ?>
        <div id="loginErrors" class="alert alert-error" hidden></div>
      <?php endif; ?>

      <form id="loginForm" action="login.php" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label for="loginEmail">Work Email</label>
          <input type="email" id="loginEmail" name="email" value="<?= e($emailValue) ?>" placeholder="you@company.com" required>
        </div>
        <div class="form-group">
          <label for="loginPassword">Password</label>
          <input type="password" id="loginPassword" name="password" placeholder="Enter your password" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Sign In</button>
      </form>
      <p class="auth-switch">Need a workspace for your company? <a href="register.php">Create one free</a></p>
      <p class="auth-switch muted-text" style="font-size:0.82rem;">Are you a customer needing help? <a href="portal.php?workspace=acme-cloud">Open Support Portal</a> (no login needed).</p>
    </section>
  </main>
</body>
</html>
