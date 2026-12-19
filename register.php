<?php
/**
 * ResolveAI — Company Workspace Onboarding (Strength Meter, Slug Preview & Instant Sign-In)
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';

start_secure_session();
if (!empty($_SESSION['user_id']) && is_manager_or_admin()) {
    header('Location: ' . home_for_role());
    exit;
}

$errors = [];
$old = [
    'full_name'    => '',
    'company_name' => '',
    'product_name' => '',
    'email'        => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token expired. Please refresh and try again.';
    }

    $old['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $old['company_name'] = trim((string) ($_POST['company_name'] ?? ''));
    $old['product_name'] = trim((string) ($_POST['product_name'] ?? ''));
    $old['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($old['full_name']) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if (mb_strlen($old['company_name']) < 2) {
        $errors[] = 'Please enter your company name.';
    }
    if (mb_strlen($old['product_name']) < 2) {
        $old['product_name'] = $old['company_name'];
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid work email address.';
    }
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
        $errors[] = 'Password must be 8+ characters with at least one letter and one number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$old['email']]);
        if ($check->fetch()) {
            $errors[] = 'An account with this work email already exists. Try signing in or resetting your password.';
        } else {
            $baseSlug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($old['company_name'])), '-') ?: 'workspace';
            $slug = $baseSlug;
            $suffix = 1;
            $slugChk = $pdo->prepare('SELECT id FROM workspaces WHERE slug = ?');
            while (true) {
                $slugChk->execute([$slug]);
                if (!$slugChk->fetch()) {
                    break;
                }
                $suffix++;
                $slug = "{$baseSlug}-{$suffix}";
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->beginTransaction();
            try {
                $wsIns = $pdo->prepare(
                    'INSERT INTO workspaces (name, slug, product_name, plan, brand_color, welcome_message)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $wsIns->execute([
                    $old['company_name'],
                    $slug,
                    $old['product_name'],
                    'Business AI',
                    '#c91845',
                    "Hi! Ask {$old['product_name']} AI anything or open a support ticket.",
                ]);
                $workspaceId = (int) $pdo->lastInsertId();

                $userIns = $pdo->prepare(
                    'INSERT INTO users (workspace_id, full_name, job_title, department, email, phone, password_hash, role)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $userIns->execute([
                    $workspaceId,
                    $old['full_name'],
                    'Support Manager',
                    'Customer Operations',
                    $old['email'],
                    '',
                    $hash,
                    'business_manager',
                ]);
                $newUserId = (int) $pdo->lastInsertId();
                $pdo->commit();

                // Seamless onboarding: sign the new manager straight into their workspace
                session_regenerate_id(true);
                $_SESSION['user_id'] = $newUserId;
                $_SESSION['workspace_id'] = $workspaceId;
                $_SESSION['workspace_slug'] = $slug;
                $_SESSION['full_name'] = $old['full_name'];
                $_SESSION['role'] = 'business_manager';

                header('Location: dashboard.php?welcome=1');
                exit;
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Could not create workspace. Please try again.';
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
  <title>Get Started — ResolveAI</title>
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
    <section class="auth-card auth-card--wide">
      <p class="auth-brand">ResolveAI</p>
      <h1>Create your workspace</h1>
      <p class="muted-text">AI chatbot, help page, and embed widget — ready in under a minute.</p>

      <?php if ($errors): ?>
        <div id="registerErrors" class="alert alert-error" role="alert">
          <ul>
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php else: ?>
        <div id="registerErrors" class="alert alert-error" role="alert" hidden></div>
      <?php endif; ?>

      <form id="registerForm" action="register.php" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="form-group">
          <label for="fullName">Your Name</label>
          <input
            type="text"
            id="fullName"
            name="full_name"
            value="<?= e($old['full_name']) ?>"
            placeholder="Alex Mercer"
            autocomplete="name"
            autofocus
            required>
        </div>

        <div class="cards">
          <div class="form-group">
            <label for="companyName">Company Name</label>
            <input
              type="text"
              id="companyName"
              name="company_name"
              value="<?= e($old['company_name']) ?>"
              placeholder="Acme Cloud"
              autocomplete="organization"
              required>
          </div>
          <div class="form-group">
            <label for="productName">Product Name</label>
            <input
              type="text"
              id="productName"
              name="product_name"
              value="<?= e($old['product_name']) ?>"
              placeholder="Acme Cloud API"
              required>
          </div>
        </div>
        <p class="slug-preview muted-text" id="slugPreview"><span class="live-dot"></span> Help page URL: <code>portal.php?workspace=your-company</code></p>

        <div class="form-group">
          <label for="regEmail">Work Email</label>
          <input
            type="email"
            id="regEmail"
            name="email"
            value="<?= e($old['email']) ?>"
            placeholder="alex@acme-cloud.com"
            autocomplete="email"
            required>
        </div>

        <div class="form-group">
          <label for="regPassword">Password</label>
          <div class="pw-wrap">
            <input
              type="password"
              id="regPassword"
              name="password"
              data-strength-target="regStrength"
              placeholder="Min 8 chars, letter + number"
              autocomplete="new-password"
              required>
            <button type="button" class="pw-toggle" data-toggle-pw="regPassword" aria-label="Show password" aria-pressed="false" title="Show password">
              <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 8 10 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="M6.61 6.61A18.5 18.5 0 0 0 2 12s3.5 8 10 8a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
            </button>
          </div>
          <p class="caps-hint" id="regCapsHint" hidden>Caps Lock is on</p>
          <div class="strength-meter" id="regStrength" hidden>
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
          <label for="confirmPassword">Confirm Password</label>
          <div class="pw-wrap">
            <input
              type="password"
              id="confirmPassword"
              name="confirm_password"
              data-match-source="regPassword"
              placeholder="Re-enter password"
              autocomplete="new-password"
              required>
            <button type="button" class="pw-toggle" data-toggle-pw="confirmPassword" aria-label="Show password" aria-pressed="false" title="Show password">
              <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 8 10 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="M6.61 6.61A18.5 18.5 0 0 0 2 12s3.5 8 10 8a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
            </button>
          </div>
          <p class="match-hint" id="confirmPasswordMatch" hidden></p>
        </div>

        <button type="submit" class="btn btn-primary btn-full">Create Workspace &amp; Continue</button>
      </form>

      <div class="auth-divider"><span>Already have a workspace?</span></div>
      <a href="login.php" class="btn btn-outline btn-full">Sign in</a>
      <p class="auth-alt-note muted-text">Customers do not need an account — they use your Help Page or chat widget directly.</p>
    </section>
  </main>
</body>
</html>
