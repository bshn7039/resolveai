<?php
/**
 * ResolveAI — Business Workspace Onboarding (Creates View 2 Business + View 3 Customer Portal)
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';

start_secure_session();
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . home_for_role());
    exit;
}

$errors = [];
$old = [
    'full_name'    => '',
    'company_name' => '',
    'product_name' => '',
    'job_title'    => '',
    'department'   => '',
    'email'        => '',
    'phone'        => '',
];

$allowedDepts = [
    'Customer Operations',
    'Engineering',
    'Product',
    'IT & Security',
    'Finance',
    'Sales & Support',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token expired. Please submit the form again.';
    }

    $old['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $old['company_name'] = trim((string) ($_POST['company_name'] ?? ''));
    $old['product_name'] = trim((string) ($_POST['product_name'] ?? ''));
    $old['job_title'] = trim((string) ($_POST['job_title'] ?? ''));
    $old['department'] = trim((string) ($_POST['department'] ?? ''));
    $old['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
    $old['phone'] = preg_replace('/[\s()-]/', '', trim((string) ($_POST['phone'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($old['full_name']) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }
    if (mb_strlen($old['company_name']) < 2) {
        $errors[] = 'Business / company name is required.';
    }
    if (mb_strlen($old['product_name']) < 2) {
        $errors[] = 'Product name is required.';
    }
    if ($old['job_title'] === '') {
        $old['job_title'] = 'Support Manager';
    }
    if (!in_array($old['department'], $allowedDepts, true)) {
        $errors[] = 'Please select a valid department.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid work email address.';
    }
    if (!preg_match('/^\+?\d{10,15}$/', $old['phone'])) {
        $errors[] = 'Phone number must be 10–15 digits.';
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
            $errors[] = 'An account with this work email already exists.';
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
                    '#4f46e5',
                    "Welcome to {$old['product_name']} Support! Ask our AI assistant or submit a ticket.",
                ]);
                $workspaceId = (int) $pdo->lastInsertId();

                $userIns = $pdo->prepare(
                    'INSERT INTO users (workspace_id, full_name, job_title, department, email, phone, password_hash, role)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $userIns->execute([
                    $workspaceId,
                    $old['full_name'],
                    $old['job_title'],
                    $old['department'],
                    $old['email'],
                    $old['phone'],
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
  <title>Start Business Workspace — ResolveAI</title>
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
      <h1>Launch ResolveAI for Your Product</h1>
      <p class="muted-text">Creates your isolated Business Manager Console and a shareable AI Customer Support Portal.</p>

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
          <label for="fullName">Your Full Name</label>
          <input type="text" id="fullName" name="full_name" value="<?= e($old['full_name']) ?>" placeholder="Jordan Taylor" required>
        </div>
        <div class="cards">
          <div class="form-group">
            <label for="companyName">Business Name</label>
            <input type="text" id="companyName" name="company_name" value="<?= e($old['company_name']) ?>" placeholder="Pulse Commerce" required>
          </div>
          <div class="form-group">
            <label for="productName">Product Supported</label>
            <input type="text" id="productName" name="product_name" value="<?= e($old['product_name']) ?>" placeholder="PulseCart API" required>
          </div>
        </div>
        <div class="cards">
          <div class="form-group">
            <label for="jobTitle">Job Title</label>
            <input type="text" id="jobTitle" name="job_title" value="<?= e($old['job_title']) ?>" placeholder="Head of Support">
          </div>
          <div class="form-group">
            <label for="department">Department</label>
            <select id="department" name="department" required>
              <option value="">Select department</option>
              <?php foreach ($allowedDepts as $dept): ?>
                <option value="<?= e($dept) ?>" <?= $old['department'] === $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label for="regEmail">Work Email</label>
          <input type="email" id="regEmail" name="email" value="<?= e($old['email']) ?>" placeholder="you@company.com" required>
        </div>
        <div class="form-group">
          <label for="phone">Phone Number</label>
          <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" placeholder="4155550142" required>
        </div>
        <div class="form-group">
          <label for="regPassword">Password</label>
          <input type="password" id="regPassword" name="password" placeholder="Min 8 chars, letter + number" required>
        </div>
        <div class="form-group">
          <label for="confirmPassword">Confirm Password</label>
          <input type="password" id="confirmPassword" name="confirm_password" placeholder="Re-enter password" required>
        </div>
        <button type="submit" class="btn btn-primary">Launch Workspace &amp; Portal</button>
      </form>
      <p class="auth-switch">Already have an account? <a href="login.php">Sign in here</a></p>
    </section>
  </main>

  <footer>
    <p>&copy; 2026 ResolveAI Inc. · Enterprise AI Service Desk Platform</p>
  </footer>
</body>
</html>
