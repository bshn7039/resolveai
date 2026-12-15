<?php
/**
 * ResolveAI — Session Login Handler (Exp 10, Program 3a)
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';

start_secure_session();
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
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
        $stmt = $pdo->prepare('SELECT id, full_name, password_hash, role FROM users WHERE email = ?');
        $stmt->execute([$emailValue]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, (string) $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['full_name'] = (string) $user['full_name'];
            $_SESSION['role'] = (string) $user['role'];
            header('Location: dashboard.php');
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
  <title>Login — ResolveAI</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="js/validate.js" defer></script>
</head>
<body>
  <header>
    <nav aria-label="Main Navigation">
      <a href="index.html" class="brand">
        <img src="assets/logo.png" alt="ResolveAI logo" width="40" height="40">
        <span>ResolveAI</span>
      </a>
      <div class="nav-links">
        <a href="index.html">Home</a>
        <a href="about.html">About</a>
        <a href="help.html">Help Centre</a>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
        <button type="button" id="themeToggle" class="btn btn-outline btn-sm">Dark Mode</button>
      </div>
    </nav>
  </header>

  <main class="container">
    <section class="auth-card">
      <h1>Sign In to ResolveAI</h1>
      <p>Access your support dashboard, AI assistant, and live ticket threads.</p>

      <?php if ($registered): ?>
        <div class="alert alert-success">Account created! Please sign in below.</div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div id="loginErrors" class="alert alert-error"><?= e($error) ?></div>
      <?php else: ?>
        <div id="loginErrors" class="alert alert-error" hidden></div>
      <?php endif; ?>

      <form id="loginForm" action="login.php" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label for="loginEmail">Institutional Email</label>
          <input type="email" id="loginEmail" name="email" value="<?= e($emailValue) ?>" placeholder="student@campus.edu" required>
        </div>
        <div class="form-group">
          <label for="loginPassword">Password</label>
          <input type="password" id="loginPassword" name="password" placeholder="Enter your password" required>
        </div>
        <button type="submit" class="btn btn-primary">Sign In</button>
      </form>
      <p class="auth-switch">New to ResolveAI? <a href="register.php">Create an account</a></p>
    </section>
  </main>

  <footer>
    <p>&copy; 2026 ResolveAI Helpdesk · CE 209 Web Programming</p>
  </footer>
</body>
</html>
