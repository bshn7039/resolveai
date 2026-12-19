<?php
/**
 * ResolveAI — Forgot Password Request (Privacy-Safe, Token-Hashed Recovery)
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';
require_once __DIR__ . '/php/auth_helpers.php';

start_secure_session();
if (!empty($_SESSION['user_id']) && is_manager_or_admin()) {
    header('Location: ' . home_for_role());
    exit;
}

$error = '';
$submitted = false;
$emailValue = '';
$devResetUrl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = strtolower(trim((string) ($_POST['email'] ?? '')));

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Security token expired. Please try again.';
    } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid work email address.';
    } else {
        $submitted = true;
        $stmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE email = ? AND role IN ('platform_admin', 'business_manager') LIMIT 1");
        $stmt->execute([$emailValue]);
        $user = $stmt->fetch();

        if ($user) {
            $rawToken = create_password_reset_token($pdo, (int) $user['id']);
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
            $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['PHP_SELF'] ?? '/login.php'))), '/');
            $resetLink = "{$scheme}://{$host}{$dir}/reset_password.php?token=" . urlencode($rawToken);

            // Attempt mail delivery if configured on host
            $mailFrom = getenv('RESOLVEAI_MAIL_FROM') ?: '';
            if ($mailFrom !== '') {
                $subject = 'Reset your ResolveAI password';
                $body = "Hi {$user['full_name']},\n\nUse this link within 30 minutes to reset your ResolveAI password:\n{$resetLink}\n\nIf you did not request this, ignore this email.\n";
                @mail((string) $user['email'], $subject, $body, "From: {$mailFrom}");
            }

            if (is_local_request()) {
                $devResetUrl = 'reset_password.php?token=' . urlencode($rawToken);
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
  <title>Reset Password — ResolveAI</title>
  <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>">
  <script src="js/validate.js?v=<?= filemtime(__DIR__ . '/js/validate.js') ?>" defer></script>
</head>
<body class="page-auth">
  <header>
    <nav aria-label="Main Navigation">
      <a href="index.html" class="brand">
        <img src="assets/logo.png" alt="ResolveAI" width="28" height="28">
        <span>ResolveAI</span>
      </a>
      <div class="nav-links">
        <a href="about.html">About</a>
        <a href="portal.php">Help Page</a>
        <a href="login.php">Sign In</a>
        <a href="register.php" class="btn btn-primary btn-sm">Get Started</a>
        <button type="button" id="themeToggle" class="btn btn-ghost btn-sm" aria-label="Toggle color theme">Dark</button>
      </div>
    </nav>
  </header>

  <main class="container">
    <section class="auth-card">
      <p class="auth-brand">Account Recovery</p>
      <h1>Forgot your password?</h1>
      <p class="muted-text">Enter your work email and we will generate a 30-minute reset link.</p>

      <?php if ($error !== ''): ?>
        <div id="forgotErrors" class="alert alert-error" role="alert"><?= e($error) ?></div>
      <?php else: ?>
        <div id="forgotErrors" class="alert alert-error" role="alert" hidden></div>
      <?php endif; ?>

      <?php if ($submitted): ?>
        <div class="alert alert-success" role="status">
          If an account exists for <strong><?= e($emailValue) ?></strong>, a password reset link is ready and expires in 30 minutes.
        </div>
        <?php if ($devResetUrl !== ''): ?>
          <div class="recovery-box">
            <p class="muted-text">
              <strong>Local Development Preview:</strong> No mail server is configured on localhost, so you can open your reset link directly:
            </p>
            <a href="<?= e($devResetUrl) ?>" class="btn btn-primary btn-sm">Reset Password Now &rarr;</a>
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <form id="forgotForm" action="forgot_password.php" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label for="forgotEmail">Work Email</label>
          <input
            type="email"
            id="forgotEmail"
            name="email"
            value="<?= e($emailValue) ?>"
            placeholder="you@company.com"
            autocomplete="email"
            autofocus
            required>
        </div>
        <button type="submit" class="btn btn-primary btn-full">Send Reset Link</button>
      </form>

      <p class="auth-switch"><a href="login.php">&larr; Back to Sign In</a></p>
    </section>
  </main>
</body>
</html>
