<?php
// Order detail + printable invoice. Visible to the customer, the assigned delivery partner, and admins.
require_once 'includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT o.*, u.name AS cust, u.email, d.name AS dname, d.phone AS dphone
                     FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN users d ON d.id=o.delivery_id WHERE o.id=?");
$st->execute([$id]);
$o = $st->fetch();
$me = $_SESSION['user'];
if (!$o || !(is_admin() || $o['user_id'] == $me['id'] || $o['delivery_id'] == $me['id'])) {
    flash('Order not found.', 'warning'); redirect(home_for_role($me['role']));
}
$its = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?"); $its->execute([$id]); $its = $its->fetchAll();
$pageTitle = "Order #$id";
require 'includes/header.php';
?>
<div class="invoice">
  <div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="<?= is_admin() ? 'admin/orders.php' : (is_delivery() ? 'delivery/index.php' : 'orders.php') ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Back</a>
    <button class="btn btn-outline-brand btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Print / Save PDF</button>
  </div>
  <div class="panel">
    <div class="d-flex justify-content-between flex-wrap gap-2 border-bottom pb-3 mb-3">
      <div><div class="fs-4 fw-bold">🍴 Food<span style="color:var(--brand)">Hub</span></div><div class="text-muted small">Tax invoice / order receipt</div></div>
      <div class="text-md-end"><div class="fw-bold">Order #<?= $o['id'] ?></div><div class="small text-muted"><?= e($o['created_at']) ?></div>
        <span class="status <?= status_class($o['status']) ?>"><?= e($o['status']) ?></span> <span class="pay-pill pay-<?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span></div>
    </div>
    <div class="no-print"><?= order_timeline($o['status']) ?></div>
    <div class="row g-3 mb-3">
      <div class="col-md-6"><div class="small text-muted">Billed to</div><strong><?= e($o['cust']) ?></strong><br><?= e($o['email']) ?><br><?= e($o['phone']) ?></div>
      <div class="col-md-6"><div class="small text-muted">Deliver to</div><?= nl2br(e($o['address'])) ?>
        <?php if ($o['dname']): ?><div class="small mt-2 text-muted">Delivery partner</div><i class="bi bi-bicycle"></i> <?= e($o['dname']) ?><?php endif; ?></div>
    </div>
    <table class="table"><thead><tr><th>Item</th><th class="text-end">Price</th><th class="text-center">Qty</th><th class="text-end">Amount</th></tr></thead>
      <?php foreach ($its as $it): ?><tr><td><?= e($it['food_name']) ?></td><td class="text-end"><?= money($it['price']) ?></td><td class="text-center"><?= $it['quantity'] ?></td><td class="text-end"><?= money($it['price'] * $it['quantity']) ?></td></tr><?php endforeach; ?>
    </table>
    <div class="ms-auto" style="max-width:320px">
      <div class="d-flex justify-content-between"><span class="text-muted">Subtotal</span><span><?= money($o['subtotal']) ?></span></div>
      <?php if ($o['discount'] > 0): ?><div class="d-flex justify-content-between text-success"><span>Discount <?= $o['coupon_code'] ? '(' . e($o['coupon_code']) . ')' : '' ?></span><span>− <?= money($o['discount']) ?></span></div><?php endif; ?>
      <div class="d-flex justify-content-between"><span class="text-muted">GST (<?= TAX_RATE ?>%)</span><span><?= money($o['tax']) ?></span></div>
      <div class="d-flex justify-content-between"><span class="text-muted">Delivery</span><span><?= $o['delivery_fee'] > 0 ? money($o['delivery_fee']) : 'FREE' ?></span></div>
      <div class="d-flex justify-content-between fs-5 fw-bold border-top pt-2 mt-2"><span>Total</span><span><?= money($o['total']) ?></span></div>
      <div class="small text-muted mt-2">Payment: <?= e($o['payment_method']) ?><?= $o['payment_ref'] ? ' · Ref ' . e($o['payment_ref']) : '' ?></div>
    </div>
  </div>
  <?php if ($o['user_id'] == $me['id'] && $o['payment_method'] === 'UPI (Demo)' && $o['payment_status'] === 'Unpaid' && $o['status'] !== 'Cancelled'): ?>
    <a href="pay.php?id=<?= $id ?>" class="btn btn-brand mt-3 no-print"><i class="bi bi-phone"></i> Pay now</a>
  <?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
