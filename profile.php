<?php
require_once 'includes/functions.php';
require_login();
$uid = $_SESSION['user']['id'];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['form'] ?? '') === 'profile') {
        $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? '');
        if ($name === '') $errors[] = 'Name is required.';
        if (!preg_match('/^[0-9+\- ]{7,20}$/', $phone)) $errors[] = 'Enter a valid phone number.';
        if (!$errors) { $pdo->prepare("UPDATE users SET name=?, phone=? WHERE id=?")->execute([$name, $phone, $uid]); flash('Profile updated.'); redirect('profile.php'); }
    } else {
        $cur = $pdo->prepare("SELECT password FROM users WHERE id=?"); $cur->execute([$uid]); $cur = $cur->fetchColumn();
        $new = $_POST['new'] ?? '';
        if (!password_verify($_POST['current'] ?? '', $cur)) $errors[] = 'Current password is incorrect.';
        elseif (strlen($new) < 6) $errors[] = 'New password must be at least 6 characters.';
        elseif ($new !== ($_POST['new2'] ?? '')) $errors[] = 'New passwords do not match.';
        else {
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            flash('Password changed successfully.'); redirect('profile.php');
        }
    }
}
$me = $pdo->prepare("SELECT * FROM users WHERE id=?"); $me->execute([$uid]); $me = $me->fetch();
$pageTitle = 'My Profile';
require 'includes/header.php';
?>
<h2 class="mb-4">My Profile</h2>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
<div class="row g-4">
  <div class="col-md-6"><form method="post" class="panel"><?= csrf_field() ?><input type="hidden" name="form" value="profile">
    <h5 class="mb-3">Details</h5>
    <label class="form-label">Email</label><input class="form-control mb-2" value="<?= e($me['email']) ?>" disabled>
    <label class="form-label">Name</label><input class="form-control mb-2" name="name" value="<?= e($me['name']) ?>" required>
    <label class="form-label">Phone</label><input class="form-control mb-3" name="phone" value="<?= e($me['phone']) ?>" required>
    <div class="small text-muted mb-3">Role: <b><?= e(ucfirst($me['role'])) ?></b></div>
    <button class="btn btn-brand">Save changes</button></form></div>
  <div class="col-md-6"><form method="post" class="panel"><?= csrf_field() ?><input type="hidden" name="form" value="password">
    <h5 class="mb-3">Change password</h5>
    <label class="form-label">Current password</label><input type="password" class="form-control mb-2" name="current" required>
    <label class="form-label">New password</label><input type="password" class="form-control mb-2" name="new" required>
    <label class="form-label">Confirm new password</label><input type="password" class="form-control mb-3" name="new2" required>
    <button class="btn btn-brand">Update password</button></form></div>
</div>
<?php require 'includes/footer.php'; ?>
