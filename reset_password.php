<?php
/**
 * ResolveAI — Set New Password via Expiring Single-Use Token
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';
require_once __DIR__ . '/php/auth_helpers.php';

start_secure_session();

$token = trim((string) ($_POST['token'] ?? $_GET['token'] ?? ''));
$record = $token !== '' ? find_valid_reset_record($pdo, $token) : null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token expired. Please try again.';
    } elseif (!$record) {
        $errors[] = 'This reset link has expired or was already used.';
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
            $errors[] = 'Password must be 8+ characters with at least one letter and one number.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        if (!$errors) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->beginTransaction();
            try {
                $uUpd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $uUpd->execute([$newHash, (int) $record['user_id']]);

                $tUpd = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?');
                $tUpd->execute([(int) $record['reset_id']]);

                $pdo->commit();
                clear_failed_logins($pdo, (string) $record['email']);
                header('Location: login.php?reset=1');
                exit;
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Could not update password. Please try again.';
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
  <title>Set New Password — ResolveAI</title>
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
      <h1>Choose a new password</h1>

      <?php if (!$record): ?>
        <div class="alert alert-error" role="alert">
          This password reset link is invalid, expired, or has already been used.
        </div>
        <a href="forgot_password.php" class="btn btn-primary btn-full">Request a new reset link</a>
        <p class="auth-switch"><a href="login.php">&larr; Back to Sign In</a></p>
      <?php else: ?>
        <p class="muted-text">Setting a new password for <strong><?= e($record['email']) ?></strong>.</p>

        <?php if ($errors): ?>
          <div id="resetErrors" class="alert alert-error" role="alert">
            <ul>
              <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php else: ?>
          <div id="resetErrors" class="alert alert-error" role="alert" hidden></div>
        <?php endif; ?>

        <form id="resetForm" action="reset_password.php" method="post" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="token" value="<?= e($token) ?>">

          <div class="form-group">
            <label for="newPassword">New Password</label>
            <div class="pw-wrap">
              <input
                type="password"
                id="newPassword"
                name="password"
                data-strength-target="resetStrength"
                placeholder="Min 8 chars, letter + number"
                autocomplete="new-password"
                autofocus
                required>
              <button type="button" class="pw-toggle" data-toggle-pw="newPassword" aria-label="Show password" aria-pressed="false" title="Show password">
                <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 8 10 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="M6.61 6.61A18.5 18.5 0 0 0 2 12s3.5 8 10 8a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
              </button>
            </div>
            <p class="caps-hint" id="resetCapsHint" hidden>Caps Lock is on</p>
            <div class="strength-meter" id="resetStrength" hidden>
              <div class="strength-track"><div class="strength-fill"></div></div>
              <div class="strength-meta">
                <span class="strength-label">Weak</span>
                <span class="strength-rules">
                  <span data-rule="len">8+ chars</span> ·
                  <span data-rule="letter">letter</span> ·
                  <span data-rule="num">number</span>
                </span>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label for="confirmNewPassword">Confirm New Password</label>
            <div class="pw-wrap">
              <input
                type="password"
                id="confirmNewPassword"
                name="confirm_password"
                data-match-source="newPassword"
                placeholder="Re-enter new password"
                autocomplete="new-password"
                required>
              <button type="button" class="pw-toggle" data-toggle-pw="confirmNewPassword" aria-label="Show password" aria-pressed="false" title="Show password">
                <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 8 10 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="M6.61 6.61A18.5 18.5 0 0 0 2 12s3.5 8 10 8a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
              </button>
            </div>
            <p class="match-hint" id="confirmNewPasswordMatch" hidden></p>
          </div>

          <button type="submit" class="btn btn-primary btn-full">Update Password</button>
        </form>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
