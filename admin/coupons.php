<?php
require '_header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['delete'])) {
        $pdo->prepare("DELETE FROM coupons WHERE id=?")->execute([(int)$_POST['delete']]); flash('Coupon deleted.');
    } elseif (isset($_POST['toggle'])) {
        $pdo->prepare("UPDATE coupons SET is_active = 1 - is_active WHERE id=?")->execute([(int)$_POST['toggle']]); flash('Coupon updated.');
    } else {
        $code = strtoupper(trim($_POST['code'] ?? '')); $type = $_POST['type'] ?? '';
        $value = (float)($_POST['value'] ?? 0); $min = max(0, (float)($_POST['min_order'] ?? 0));
        $exp = $_POST['expires_at'] ?: null;
        if (!preg_match('/^[A-Z0-9]{3,30}$/', $code)) flash('Code must be 3-30 letters or digits.', 'danger');
        elseif (!in_array($type, ['percent', 'flat'], true) || $value <= 0 || ($type === 'percent' && $value > 100)) flash('Enter a valid discount value.', 'danger');
        else {
            try { $pdo->prepare("INSERT INTO coupons (code,type,value,min_order,expires_at) VALUES (?,?,?,?,?)")->execute([$code, $type, $value, $min, $exp]); flash('Coupon created.'); }
            catch (PDOException $e) { flash('That code already exists.', 'danger'); }
        }
    }
    redirect('admin/coupons.php');
}
$coupons = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM orders o WHERE o.coupon_code=c.code AND o.status<>'Cancelled') AS used FROM coupons c ORDER BY c.id DESC")->fetchAll();
?>
<h3 class="mb-3">Coupons</h3>
<form method="post" class="panel mb-4"><?= csrf_field() ?>
  <h6>Create coupon</h6>
  <div class="row g-2">
    <div class="col-md-3"><input class="form-control" name="code" placeholder="CODE e.g. SAVE15" required style="text-transform:uppercase"></div>
    <div class="col-md-2"><select class="form-select" name="type"><option value="percent">Percent %</option><option value="flat">Flat ₹</option></select></div>
    <div class="col-md-2"><input type="number" step="0.01" min="0.01" class="form-control" name="value" placeholder="Value" required></div>
    <div class="col-md-2"><input type="number" step="1" min="0" class="form-control" name="min_order" placeholder="Min order ₹" value="0"></div>
    <div class="col-md-2"><input type="date" class="form-control" name="expires_at" title="Expiry (optional)"></div>
    <div class="col-md-1"><button class="btn btn-brand w-100">Add</button></div>
  </div>
</form>
<div class="table-card"><table class="table align-middle">
<tr><th>Code</th><th>Discount</th><th>Min order</th><th>Expires</th><th>Used</th><th>Status</th><th></th></tr>
<?php foreach ($coupons as $c): ?>
<tr><td><span class="coupon-chip"><?= e($c['code']) ?></span></td>
<td><?= $c['type'] === 'percent' ? (float)$c['value'] . '%' : money($c['value']) ?></td><td><?= money($c['min_order']) ?></td>
<td><?= e($c['expires_at'] ?? 'Never') ?></td><td><?= $c['used'] ?></td>
<td><span class="status <?= $c['is_active'] ? 'status-Delivered' : 'status-Cancelled' ?>"><?= $c['is_active'] ? 'Active' : 'Disabled' ?></span></td>
<td class="text-end"><form method="post" class="d-inline"><?= csrf_field() ?>
  <button class="btn btn-sm btn-outline-secondary" name="toggle" value="<?= $c['id'] ?>"><?= $c['is_active'] ? 'Disable' : 'Enable' ?></button>
  <button class="btn btn-sm btn-outline-danger" name="delete" value="<?= $c['id'] ?>" onclick="return confirm('Delete this coupon?')">Delete</button></form></td></tr>
<?php endforeach; ?></table></div>
<?php require '_footer.php'; ?>
