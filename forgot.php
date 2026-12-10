<?php
require_once 'includes/functions.php';
$link = null; $sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = $pdo->prepare("SELECT id FROM users WHERE email=? AND is_blocked=0");
    $st->execute([trim($_POST['email'] ?? '')]);
    if ($u = $st->fetch()) {
        $token = bin2hex(random_bytes(32));
        $pdo->prepare("UPDATE users SET reset_token_hash=?, reset_expires=DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id=?")
            ->execute([hash('sha256', $token), $u['id']]);
        // A real site would email this link. XAMPP has no mail server, so it is shown on screen (demo mode).
        $link = BASE_URL . '/reset.php?token=' . $token;
    }
    $sent = true;
}
$pageTitle = 'Forgot password';
require 'includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card row g-0">
  <div class="col-md-5 auth-side d-none d-md-flex"><div class="big">🔑</div><h3 class="mt-3">Forgot password?</h3><p class="mb-0 opacity-75">Enter your email and we'll create a reset link valid for 30 minutes.</p></div>
  <div class="col-md-7 auth-form">
    <h3 class="mb-3">Reset password</h3>
    <?php if ($sent): ?>
      <div class="alert alert-success small">If that email is registered, a reset link has been created.</div>
      <?php if ($link): ?>
        <div class="alert alert-warning small"><b>Demo mode:</b> email sending is not configured on XAMPP, so the link is shown here instead.<br>
        <a href="<?= e($link) ?>" class="fw-bold">Open reset link</a></div>
      <?php endif; ?>
    <?php endif; ?>
    <form method="post" class="d-flex flex-column"><?= csrf_field() ?>
      <label class="form-label">Email</label><input type="email" class="form-control mb-3" name="email" required>
      <button class="btn btn-brand w-100 mt-2">Create reset link</button>
      <small class="d-block mt-3 text-muted text-center"><a href="login.php">Back to login</a></small>
    </form>
  </div></div></div>
<?php require 'includes/footer.php'; ?>
