<?php
/**
 * ResolveAI — Server-Side Validation & User Registration (Exp 10, Program 2)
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
    'full_name'   => '',
    'roll_emp_id' => '',
    'department'  => '',
    'email'       => '',
    'phone'       => '',
];

$allowedDepts = ['Computer Engineering', 'Information Technology', 'Electronics', 'Administration'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token expired. Please submit the form again.';
    }

    $old['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $old['roll_emp_id'] = trim((string) ($_POST['roll_emp_id'] ?? ''));
    $old['department'] = trim((string) ($_POST['department'] ?? ''));
    $old['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
    $old['phone'] = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($old['full_name']) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }
    if (!preg_match('/^[A-Za-z0-9-]{3,24}$/', $old['roll_emp_id'])) {
        $errors[] = 'Roll / Employee ID must be 3–24 letters, numbers, or hyphens.';
    }
    if (!in_array($old['department'], $allowedDepts, true)) {
        $errors[] = 'Please select a valid department.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid institutional email address.';
    }
    if (!preg_match('/^\d{10}$/', $old['phone'])) {
        $errors[] = 'Phone number must be exactly 10 digits.';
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
            $errors[] = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare(
                'INSERT INTO users (full_name, roll_emp_id, department, email, phone, password_hash, role)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                $old['full_name'],
                $old['roll_emp_id'],
                $old['department'],
                $old['email'],
                $old['phone'],
                $hash,
                'user', // Always force standard user role on public signup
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
  <title>Register — ResolveAI</title>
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
      <h1>Create Your ResolveAI Account</h1>
      <p>Register with your campus Roll or Employee ID to submit and track tickets.</p>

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
          <input type="text" id="fullName" name="full_name" value="<?= e($old['full_name']) ?>" placeholder="Aarav Sharma" required>
        </div>
        <div class="form-group">
          <label for="rollEmpId">Roll / Employee ID</label>
          <input type="text" id="rollEmpId" name="roll_emp_id" value="<?= e($old['roll_emp_id']) ?>" placeholder="CE2026-042" required>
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
          <label for="regEmail">Institutional Email</label>
          <input type="email" id="regEmail" name="email" value="<?= e($old['email']) ?>" placeholder="aarav@campus.edu" required>
        </div>
        <div class="form-group">
          <label for="phone">Phone Number</label>
          <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" placeholder="9876543210" required>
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
      <p class="auth-switch">Already registered? <a href="login.php">Sign in here</a></p>
    </section>
  </main>

  <footer>
    <p>&copy; 2026 ResolveAI Helpdesk · CE 209 Web Programming</p>
  </footer>
</body>
</html>
