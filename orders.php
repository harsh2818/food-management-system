<?php
require_once 'includes/functions.php';
require_login();
$uid = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $oid = (int)($_POST['cancel'] ?? 0);
    $st = $pdo->prepare("SELECT id FROM orders WHERE id=? AND user_id=? AND status='Pending'");
    $st->execute([$oid, $uid]);
    if ($st->fetch()) { set_order_status($pdo, $oid, 'Cancelled'); flash('Order cancelled.'); }
    redirect('orders.php');
}
$pageTitle = 'My Orders';
require 'includes/header.php';
$st = $pdo->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY id DESC");
$st->execute([$uid]);
$orders = $st->fetchAll();
$itSt = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?");
?>
<h2 class="mb-4">My Orders</h2>
<?php if (!$orders): ?><div class="panel text-center py-5"><div class="display-1">📦</div><h5>No orders yet</h5><a href="index.php" class="btn btn-brand mt-2">Order something tasty</a></div><?php endif; ?>
<?php foreach ($orders as $o): $itSt->execute([$o['id']]); $its = $itSt->fetchAll(); ?>
<div class="card order-card mb-3">
  <div class="card-header d-flex justify-content-between flex-wrap gap-2">
    <span><strong>Order #<?= $o['id'] ?></strong> <small class="text-muted ms-2"><?= e($o['created_at']) ?></small></span>
    <span><span class="pay-pill pay-<?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span> <span class="status <?= status_class($o['status']) ?>"><?= e($o['status']) ?></span></span>
  </div>
  <div class="card-body">
    <?= order_timeline($o['status']) ?>
    <?php foreach ($its as $it): ?>
      <div class="d-flex justify-content-between"><span><?= e($it['food_name']) ?> × <?= $it['quantity'] ?></span><span><?= money($it['price'] * $it['quantity']) ?></span></div>
    <?php endforeach; ?>
    <hr class="my-2"><div class="d-flex justify-content-between fw-bold"><span>Total <small class="fw-normal text-muted">(<?= e($o['payment_method']) ?>)</small></span><span><?= money($o['total']) ?></span></div>
    <small class="text-muted">Deliver to: <?= e($o['address']) ?></small>
    <div class="d-flex flex-wrap gap-2 mt-3">
      <a class="btn btn-sm btn-outline-brand" href="order.php?id=<?= $o['id'] ?>"><i class="bi bi-receipt"></i> Details &amp; invoice</a>
      <?php if ($o['payment_method'] === 'UPI (Demo)' && $o['payment_status'] === 'Unpaid' && $o['status'] !== 'Cancelled'): ?>
        <a class="btn btn-sm btn-brand" href="pay.php?id=<?= $o['id'] ?>"><i class="bi bi-phone"></i> Pay now</a>
      <?php endif; ?>
      <?php if ($o['status'] === 'Delivered'): foreach ($its as $it): if ($it['food_id']): ?>
        <a class="btn btn-sm btn-outline-secondary" href="food.php?id=<?= $it['food_id'] ?>"><i class="bi bi-star"></i> Rate <?= e($it['food_name']) ?></a>
      <?php endif; endforeach; endif; ?>
      <?php if ($o['status'] === 'Pending'): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="cancel" value="<?= $o['id'] ?>">
        <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Cancel this order?')">Cancel order</button></form>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php require 'includes/footer.php'; ?>
