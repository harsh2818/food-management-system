<?php
require_once 'includes/functions.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = $pdo->prepare("SELECT * FROM users WHERE email=?");
    $st->execute([trim($_POST['email'] ?? '')]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        if ($u['is_blocked']) {
            $error = 'This account has been blocked. Please contact the admin.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'role' => $u['role'], 'phone' => $u['phone']];
            redirect(home_for_role($u['role']));
        }
    } else {
        $error = 'Invalid email or password.';
    }
}
$pageTitle = 'Login';
require 'includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card row g-0">
  <div class="col-md-5 auth-side d-none d-md-flex"><div class="big">🍔</div><h3 class="mt-3">Welcome back!</h3><p class="mb-0 opacity-75">Log in to order your favourite food and track your orders.</p></div>
  <div class="col-md-7 auth-form">
<h3 class="mb-3">Login</h3>
<?php if ($error): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="d-flex flex-column">
  <?= csrf_field() ?>
  <label class="form-label">Email</label><input type="email" class="form-control mb-2" name="email" required>
  <label class="form-label">Password</label><input type="password" class="form-control mb-3" name="password" required>
  <button class="btn btn-brand w-100 mt-2">Login</button>
  <small class="d-block mt-3 text-muted text-center"><a href="forgot.php">Forgot password?</a> · No account? <a href="register.php">Register</a></small>
</form>
  </div></div></div>
<?php require 'includes/footer.php'; ?>
