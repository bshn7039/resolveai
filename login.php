<?php
/**
 * ResolveAI — Sign In (Rate-Limited, CSRF-Protected, Remember-Me & Password Recovery)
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
$emailValue = '';
$rememberChecked = false;
$registered = isset($_GET['registered']);
$resetSuccess = isset($_GET['reset']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $rememberChecked = isset($_POST['remember']);

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Security token expired. Please refresh and try again.';
    } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid work email and password.';
    } else {
        $lockMinutes = login_lockout_minutes($pdo, $emailValue);
        if ($lockMinutes > 0) {
            $error = "Too many failed sign-in attempts. Wait {$lockMinutes} minute(s) or reset your password.";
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
                clear_failed_logins($pdo, $emailValue);
                session_regenerate_id(true);

                if ($rememberChecked) {
                    setcookie(session_name(), session_id(), [
                        'expires'  => time() + 2592000,
                        'path'     => '/',
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }

                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['workspace_id'] = $user['workspace_id'] !== null ? (int) $user['workspace_id'] : null;
                $_SESSION['workspace_slug'] = (string) ($user['workspace_slug'] ?? '');
                $_SESSION['full_name'] = (string) $user['full_name'];
                $_SESSION['role'] = (string) $user['role'];
                header('Location: ' . home_for_role());
                exit;
            }

            record_failed_login($pdo, $emailValue);
            $error = 'Incorrect email or password. Try again or reset your password.';
        }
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
<body class="page-auth">
  <header>
    <nav aria-label="Main Navigation">
      <a href="index.html" class="brand">
        <img src="assets/logo.png" alt="ResolveAI" width="28" height="28">
        <span>ResolveAI</span>
      </a>
      <div class="nav-links">
        <a href="about.html">About</a>
        <a href="portal.php?workspace=acme-cloud">Help Page</a>
        <a href="login.php">Sign In</a>
        <a href="register.php" class="btn btn-primary btn-sm">Get Started</a>
        <button type="button" id="themeToggle" class="btn btn-ghost btn-sm" aria-label="Toggle color theme">Dark</button>
      </div>
    </nav>
  </header>

  <main class="container">
    <section class="auth-card">
      <p class="auth-brand">ResolveAI</p>
      <h1>Welcome back</h1>
      <p class="muted-text">Sign in to your team workspace.</p>

      <?php if ($registered): ?>
        <div class="alert alert-success">Workspace created. Sign in below to manage tickets and grab your website widget.</div>
      <?php endif; ?>

      <?php if ($resetSuccess): ?>
        <div class="alert alert-success">Your password has been updated. Sign in with your new password.</div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div id="loginErrors" class="alert alert-error" role="alert"><?= e($error) ?></div>
      <?php else: ?>
        <div id="loginErrors" class="alert alert-error" role="alert" hidden></div>
      <?php endif; ?>

      <form id="loginForm" action="login.php" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label for="loginEmail">Work Email</label>
          <input
            type="email"
            id="loginEmail"
            name="email"
            value="<?= e($emailValue) ?>"
            placeholder="you@company.com"
            autocomplete="email"
            autofocus
            required>
          <p class="field-error" id="loginEmailErr" hidden></p>
        </div>

        <div class="form-group">
          <div class="label-row">
            <label for="loginPassword">Password</label>
            <a href="forgot_password.php" class="forgot-link">Forgot password?</a>
          </div>
          <div class="pw-wrap">
            <input
              type="password"
              id="loginPassword"
              name="password"
              placeholder="Enter your password"
              autocomplete="current-password"
              required>
            <button type="button" class="pw-toggle" data-toggle-pw="loginPassword" aria-label="Show password" aria-pressed="false">Show</button>
          </div>
          <p class="caps-hint" id="loginCapsHint" hidden>Caps Lock is on</p>
          <p class="field-error" id="loginPasswordErr" hidden></p>
        </div>

        <div class="form-group">
          <label class="check-row">
            <input type="checkbox" name="remember" value="1" <?= $rememberChecked ? 'checked' : '' ?>>
            <span>Keep me signed in for 30 days</span>
          </label>
        </div>

        <button type="submit" class="btn btn-primary btn-full">Sign In</button>
      </form>

      <div class="auth-divider"><span>New to ResolveAI?</span></div>
      <p class="auth-switch" style="margin-top:0;"><a href="register.php" class="btn btn-outline btn-full">Create a free workspace</a></p>
      <p class="auth-switch muted-text" style="font-size:0.84rem;">Customer looking for support? <a href="portal.php?workspace=acme-cloud">Open Help Page</a> (no account needed).</p>
    </section>
  </main>
</body>
</html>
