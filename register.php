<?php
/**
 * ResolveAI — Company Signup (Creates Business Workspace + Manager Account)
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
        $errors[] = 'Security token expired. Please try again.';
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
        $errors[] = 'Enter a valid work email.';
    }
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
        $errors[] = 'Password must be 8+ characters with at least one letter and one number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$old['email']]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists.';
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
                    '#e11d48',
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
                $pdo->commit();
                header('Location: login.php?registered=1');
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
      <h1>Create your support workspace</h1>
      <p class="muted-text">Set up your AI chatbot, help page, and embeddable website widget in 30 seconds.</p>

      <?php if ($errors): ?>
        <div id="registerErrors" class="alert alert-error">
          <ul>
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php else: ?>
        <div id="registerErrors" class="alert alert-error" hidden></div>
      <?php endif; ?>

      <form id="registerForm" action="register.php" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label for="fullName">Your Name</label>
          <input type="text" id="fullName" name="full_name" value="<?= e($old['full_name']) ?>" placeholder="Alex Mercer" required>
        </div>
        <div class="cards">
          <div class="form-group">
            <label for="companyName">Company Name</label>
            <input type="text" id="companyName" name="company_name" value="<?= e($old['company_name']) ?>" placeholder="Acme Cloud" required>
          </div>
          <div class="form-group">
            <label for="productName">Product Name</label>
            <input type="text" id="productName" name="product_name" value="<?= e($old['product_name']) ?>" placeholder="Acme Cloud API" required>
          </div>
        </div>
        <div class="form-group">
          <label for="regEmail">Work Email</label>
          <input type="email" id="regEmail" name="email" value="<?= e($old['email']) ?>" placeholder="alex@acme-cloud.com" required>
        </div>
        <div class="form-group">
          <label for="regPassword">Password</label>
          <input type="password" id="regPassword" name="password" placeholder="Min 8 chars, letter + number" required>
        </div>
        <div class="form-group">
          <label for="confirmPassword">Confirm Password</label>
          <input type="password" id="confirmPassword" name="confirm_password" placeholder="Re-enter password" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Create Workspace</button>
      </form>
      <p class="auth-switch">Already have a workspace? <a href="login.php">Sign in</a></p>
    </section>
  </main>
</body>
</html>
