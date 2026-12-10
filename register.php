<?php
require_once 'includes/functions.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? ''); $pass = $_POST['password'] ?? '';
    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (!preg_match('/^[0-9+\- ]{7,20}$/', $phone)) $errors[] = 'Enter a valid phone number.';
    if (strlen($pass) < 6) $errors[] = 'Password must be at least 6 characters.';
    if (!$errors) {
        $st = $pdo->prepare("SELECT id FROM users WHERE email=?"); $st->execute([$email]);
        if ($st->fetch()) $errors[] = 'Email already registered.';
        else {
            $pdo->prepare("INSERT INTO users (name,email,password,phone) VALUES (?,?,?,?)")
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $phone]);
            flash('Registration successful. Please log in.');
            redirect('login.php');
        }
    }
}
$pageTitle = 'Register';
require 'includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card row g-0">
  <div class="col-md-5 auth-side d-none d-md-flex"><div class="big">🥗</div><h3 class="mt-3">Join FoodHub</h3><p class="mb-0 opacity-75">Create an account and get food delivered in minutes.</p></div>
  <div class="col-md-7 auth-form">
<h3 class="mb-3">Create account</h3>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2 small"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="d-flex flex-column">
  <?= csrf_field() ?>
  <label class="form-label">Name</label><input class="form-control mb-2" name="name" value="<?= e($_POST['name'] ?? '') ?>" required>
  <label class="form-label">Email</label><input type="email" class="form-control mb-2" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
  <label class="form-label">Phone</label><input class="form-control mb-2" name="phone" value="<?= e($_POST['phone'] ?? '') ?>" required>
  <label class="form-label">Password</label><input type="password" class="form-control mb-3" name="password" required>
  <button class="btn btn-brand w-100 mt-2">Register</button>
</form>
  </div></div></div>
<?php require 'includes/footer.php'; ?>
