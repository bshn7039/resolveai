<?php
/**
 * ResolveAI — Workspace Account Registration
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';

start_secure_session();
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$old = [
    'full_name'    => '',
    'company_name' => '',
    'job_title'    => '',
    'department'   => '',
    'email'        => '',
    'phone'        => '',
];

$allowedDepts = [
    'Engineering',
    'Product',
    'Customer Operations',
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
        $errors[] = 'Company or organization name is required.';
    }
    if ($old['job_title'] === '') {
        $old['job_title'] = 'Team Member';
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
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare(
                'INSERT INTO users (full_name, company_name, job_title, department, email, phone, password_hash, role)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                $old['full_name'],
                $old['company_name'],
                $old['job_title'],
                $old['department'],
                $old['email'],
                $old['phone'],
                $hash,
                'user',
            ]);
            header('Location: login.php?registered=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Start Workspace — ResolveAI Service Desk</title>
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
        <a href="about.html">Security &amp; SLA</a>
        <a href="help.html">Knowledge Base</a>
        <a href="login.php">Sign In</a>
        <a href="register.php" class="btn btn-primary btn-sm">Start Workspace</a>
        <button type="button" id="themeToggle" class="btn btn-outline btn-sm">Dark Mode</button>
      </div>
    </nav>
  </header>

  <main class="container">
    <section class="auth-card">
      <h1>Create Your Support Account</h1>
      <p class="muted-text">Onboard your organization to submit incidents, run AI diagnostics, and track live SLAs.</p>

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
          <label for="fullName">Full Name</label>
          <input type="text" id="fullName" name="full_name" value="<?= e($old['full_name']) ?>" placeholder="Alex Mercer" required>
        </div>
        <div class="cards">
          <div class="form-group">
            <label for="companyName">Company / Organization</label>
            <input type="text" id="companyName" name="company_name" value="<?= e($old['company_name']) ?>" placeholder="Acme Cloud Inc." required>
          </div>
          <div class="form-group">
            <label for="jobTitle">Job Title</label>
            <input type="text" id="jobTitle" name="job_title" value="<?= e($old['job_title']) ?>" placeholder="DevOps Lead">
          </div>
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
        <div class="form-group">
          <label for="regEmail">Work Email</label>
          <input type="email" id="regEmail" name="email" value="<?= e($old['email']) ?>" placeholder="alex@company.com" required>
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
        <button type="submit" class="btn btn-primary">Create Account</button>
      </form>
      <p class="auth-switch">Already have an account? <a href="login.php">Sign in here</a></p>
    </section>
  </main>

  <footer>
    <p>&copy; 2026 ResolveAI Inc. · Enterprise AI Service Desk Platform</p>
  </footer>
</body>
</html>
