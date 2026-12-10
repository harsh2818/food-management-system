<?php
require_once 'includes/functions.php';
$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$hash = hash('sha256', (string)$token);
$st = $pdo->prepare("SELECT id FROM users WHERE reset_token_hash=? AND reset_expires > NOW()");
$st->execute([$hash]);
$u = $token ? $st->fetch() : false;
$error = '';
if ($u && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $p1 = $_POST['password'] ?? ''; $p2 = $_POST['password2'] ?? '';
    if (strlen($p1) < 6) $error = 'Password must be at least 6 characters.';
    elseif ($p1 !== $p2) $error = 'Passwords do not match.';
    else {
        $pdo->prepare("UPDATE users SET password=?, reset_token_hash=NULL, reset_expires=NULL WHERE id=?")
            ->execute([password_hash($p1, PASSWORD_DEFAULT), $u['id']]);
        flash('Password updated. Please log in.');
        redirect('login.php');
    }
}
$pageTitle = 'Set new password';
require 'includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card row g-0">
  <div class="col-md-5 auth-side d-none d-md-flex"><div class="big">🔐</div><h3 class="mt-3">New password</h3><p class="mb-0 opacity-75">Choose something you will remember.</p></div>
  <div class="col-md-7 auth-form">
  <?php if (!$u): ?>
    <h3 class="mb-3">Link expired</h3><div class="alert alert-danger small">This reset link is invalid or has expired.</div><a href="forgot.php" class="btn btn-brand">Request a new link</a>
  <?php else: ?>
    <h3 class="mb-3">Set new password</h3>
    <?php if ($error): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="d-flex flex-column"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
      <label class="form-label">New password</label><input type="password" class="form-control mb-2" name="password" required>
      <label class="form-label">Confirm password</label><input type="password" class="form-control mb-3" name="password2" required>
      <button class="btn btn-brand w-100 mt-2">Update password</button>
    </form>
  <?php endif; ?>
  </div></div></div>
<?php require 'includes/footer.php'; ?>
