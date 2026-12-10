<?php
require '_header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    set_order_status($pdo, (int)$_POST['id'], $_POST['status'] ?? '');
    flash('Order status updated.');
    redirect('admin/orders.php' . (!empty($_POST['f']) ? '?status=' . urlencode($_POST['f']) : ''));
}
$f = in_array($_GET['status'] ?? '', ORDER_STATUSES, true) ? $_GET['status'] : '';
$sql = "SELECT o.*, u.name, u.email, d.name AS dname FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN users d ON d.id=o.delivery_id"
     . ($f ? " WHERE o.status=?" : "") . " ORDER BY o.id DESC";
$st = $pdo->prepare($sql); $st->execute($f ? [$f] : []); $orders = $st->fetchAll();
$itSt = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?");
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <h3 class="mb-0">Orders</h3>
  <div class="seg"><a class="<?= !$f ? 'active' : '' ?>" href="orders.php">All</a>
  <?php foreach (ORDER_STATUSES as $s): ?><a class="<?= $f === $s ? 'active' : '' ?>" href="?status=<?= urlencode($s) ?>"><?= $s ?></a><?php endforeach; ?></div>
</div>
<div class="alert alert-light border small">Flow: <b>Pending</b> → set to <b>Preparing</b> → a delivery partner accepts it (<b>Out for Delivery</b>) → partner marks <b>Delivered</b>.</div>
<div class="table-card"><table class="table align-middle">
<tr><th>#</th><th>Customer</th><th>Items</th><th>Total / payment</th><th>Delivery</th><th>Status</th></tr>
<?php foreach ($orders as $o): $itSt->execute([$o['id']]); ?>
<tr><td><a href="../order.php?id=<?= $o['id'] ?>"><?= $o['id'] ?></a><br><small class="text-muted"><?= e($o['created_at']) ?></small></td>
<td><?= e($o['name']) ?><br><small><?= e($o['email']) ?></small></td>
<td class="small"><?php foreach ($itSt->fetchAll() as $it) echo e($it['food_name']) . ' × ' . $it['quantity'] . '<br>'; ?></td>
<td><?= money($o['total']) ?><br><small class="text-muted"><?= e($o['payment_method']) ?></small> <span class="pay-pill pay-<?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span></td>
<td class="small"><?= $o['dname'] ? '<i class="bi bi-bicycle"></i> ' . e($o['dname']) : '<span class="text-muted">—</span>' ?><br><span class="text-muted"><?= e($o['address']) ?></span></td>
<td style="min-width:210px"><form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><input type="hidden" name="f" value="<?= e($f) ?>">
  <select name="status" class="form-select form-select-sm">
    <?php foreach (ORDER_STATUSES as $s): ?><option <?= $o['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
  </select><button class="btn btn-sm btn-brand">Save</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$orders): ?><tr><td colspan="6" class="text-center text-muted py-4">No orders.</td></tr><?php endif; ?></table></div>
<?php require '_footer.php'; ?>
