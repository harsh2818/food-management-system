<?php
require '_header.php';
$me = $_SESSION['user']['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['block'])) {
        $uid = (int)$_POST['block'];
        if ($uid === $me) flash('You cannot block your own account.', 'danger');
        else { $pdo->prepare("UPDATE users SET is_blocked = 1 - is_blocked WHERE id=?")->execute([$uid]); flash('User status updated.'); }
    } else {
        $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $phone = trim($_POST['phone'] ?? '');
        $role = $_POST['role'] ?? ''; $pass = $_POST['password'] ?? '';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('Enter a name and a valid email.', 'danger');
        elseif (!in_array($role, ['admin', 'delivery', 'customer'], true)) flash('Invalid role.', 'danger');
        elseif (!preg_match('/^[0-9+\- ]{7,20}$/', $phone)) flash('Enter a valid phone number.', 'danger');
        elseif (strlen($pass) < 6) flash('Password must be at least 6 characters.', 'danger');
        else {
            try { $pdo->prepare("INSERT INTO users (name,email,password,phone,role) VALUES (?,?,?,?,?)")->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $phone, $role]); flash(ucfirst($role) . ' account created.'); }
            catch (PDOException $e) { flash('That email is already registered.', 'danger'); }
        }
    }
    redirect('admin/users.php');
}
$users = $pdo->query("SELECT u.id,u.name,u.email,u.phone,u.role,u.is_blocked,u.created_at,
   (SELECT COUNT(*) FROM orders o WHERE o.user_id=u.id) AS orders_cnt,
   (SELECT COUNT(*) FROM orders o WHERE o.delivery_id=u.id AND o.status='Delivered') AS delivered_cnt
   FROM users u ORDER BY u.id")->fetchAll();
$roleBadge = ['admin' => 'bg-dark', 'delivery' => 'bg-primary', 'customer' => 'bg-secondary'];
?>
<h3 class="mb-3">Users</h3>
<form method="post" class="panel mb-4"><?= csrf_field() ?>
  <h6>Create account (admin, delivery partner or customer)</h6>
  <div class="row g-2">
    <div class="col-md-3"><input class="form-control" name="name" placeholder="Full name" required></div>
    <div class="col-md-3"><input type="email" class="form-control" name="email" placeholder="Email" required></div>
    <div class="col-md-2"><input class="form-control" name="phone" placeholder="Phone" required></div>
    <div class="col-md-2"><select class="form-select" name="role"><option value="delivery">Delivery partner</option><option value="admin">Admin</option><option value="customer">Customer</option></select></div>
    <div class="col-md-2"><input type="password" class="form-control" name="password" placeholder="Password" required></div>
  </div>
  <button class="btn btn-brand mt-3">Create account</button>
</form>
<div class="table-card"><table class="table align-middle">
<tr><th>#</th><th>Name</th><th>Email / phone</th><th>Role</th><th>Activity</th><th>Status</th><th></th></tr>
<?php foreach ($users as $u): ?>
<tr><td><?= $u['id'] ?></td><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?><br><small class="text-muted"><?= e($u['phone']) ?></small></td>
<td><span class="badge <?= $roleBadge[$u['role']] ?>"><?= e($u['role']) ?></span></td>
<td class="small"><?= $u['role'] === 'delivery' ? $u['delivered_cnt'] . ' delivered' : $u['orders_cnt'] . ' orders' ?></td>
<td><span class="status <?= $u['is_blocked'] ? 'status-Cancelled' : 'status-Delivered' ?>"><?= $u['is_blocked'] ? 'Blocked' : 'Active' ?></span></td>
<td class="text-end"><?php if ($u['id'] != $me): ?><form method="post"><?= csrf_field() ?>
  <button class="btn btn-sm <?= $u['is_blocked'] ? 'btn-outline-success' : 'btn-outline-danger' ?>" name="block" value="<?= $u['id'] ?>" onclick="return confirm('<?= $u['is_blocked'] ? 'Unblock' : 'Block' ?> this user?')"><?= $u['is_blocked'] ? 'Unblock' : 'Block' ?></button></form>
  <?php else: ?><small class="text-muted">(you)</small><?php endif; ?></td></tr>
<?php endforeach; ?></table></div>
<?php require '_footer.php'; ?>
