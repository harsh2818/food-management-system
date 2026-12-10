<?php
require_once 'includes/functions.php';
if (is_delivery()) { flash('Delivery partners cannot place orders.', 'warning'); redirect('delivery/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'add' && $id) {
        $chk = $pdo->prepare("SELECT id FROM food_items WHERE id=? AND is_available=1");
        $chk->execute([$id]);
        if ($chk->fetch()) {
            $_SESSION['cart'][$id] = min(20, ($_SESSION['cart'][$id] ?? 0) + 1);
            flash('Added to cart.');
        }
        redirect(($_POST['back'] ?? '') ?: 'index.php');
    } elseif ($action === 'update') {
        foreach ($_POST['qty'] ?? [] as $fid => $q) {
            $q = (int)$q;
            if ($q <= 0) unset($_SESSION['cart'][(int)$fid]);
            else $_SESSION['cart'][(int)$fid] = min(20, $q);
        }
        flash('Cart updated.');
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][(int)($_POST['remove'] ?? 0)]);
    } elseif ($action === 'coupon') {
        $sub = array_sum(array_column(cart_items($pdo), 'subtotal'));
        [$c, $err] = check_coupon($pdo, $_POST['code'] ?? '', $sub);
        if ($c) { $_SESSION['coupon'] = $c['code']; flash("Coupon {$c['code']} applied!"); }
        else flash($err, 'danger');
    } elseif ($action === 'remove_coupon') {
        unset($_SESSION['coupon']);
    }
    redirect('cart.php');
}

$pageTitle = 'Your Cart';
require 'includes/header.php';
$items = cart_items($pdo);
[$t, $coupon] = cart_totals($pdo, $items);
$avail = $pdo->query("SELECT * FROM coupons WHERE is_active=1 AND (expires_at IS NULL OR expires_at>=CURDATE()) ORDER BY min_order")->fetchAll();
?>
<h2 class="mb-4">Your Cart</h2>
<?php if (!$items): ?>
  <div class="panel text-center py-5"><div class="display-1">🛒</div><h5 class="mt-2">Your cart is empty</h5>
  <p class="text-muted">Add something delicious from the menu.</p><a href="index.php" class="btn btn-brand">Browse menu</a></div>
<?php else: ?>
<div class="row g-4">
  <div class="col-lg-8">
  <form method="post" id="cartForm">
    <?= csrf_field() ?><input type="hidden" name="action" value="update">
    <div class="table-card"><table class="table align-middle mb-0">
      <thead><tr><th>Item</th><th>Price</th><th style="width:100px">Qty</th><th>Subtotal</th><th></th></tr></thead>
      <?php foreach ($items as $i): ?>
      <tr>
        <td><div class="d-flex align-items-center gap-3"><img class="cart-img" src="<?= food_image($i['image']) ?>" alt=""><span><?= veg_mark($i['is_veg']) ?> <strong><?= e($i['name']) ?></strong></span></div></td>
        <td><?= money($i['price']) ?></td>
        <td><input type="number" min="0" max="20" class="form-control form-control-sm" name="qty[<?= $i['id'] ?>]" value="<?= $i['qty'] ?>"></td>
        <td class="fw-semibold"><?= money($i['subtotal']) ?></td>
        <td><button class="btn btn-sm btn-outline-danger" name="remove" value="<?= $i['id'] ?>" formnovalidate onclick="this.form.elements['action'].value='remove'"><i class="bi bi-trash"></i></button></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <button class="btn btn-outline-brand mt-3">Update quantities</button>
  </form>
  </div>
  <div class="col-lg-4"><div class="panel">
    <h5 class="mb-3">Bill details</h5>
    <?php if ($coupon): ?>
      <form method="post" class="d-flex justify-content-between align-items-center mb-3"><?= csrf_field() ?><input type="hidden" name="action" value="remove_coupon">
        <span><span class="coupon-chip"><?= e($coupon['code']) ?></span> applied</span><button class="btn btn-sm btn-link text-danger p-0">Remove</button></form>
    <?php else: ?>
      <form method="post" class="input-group mb-2"><?= csrf_field() ?><input type="hidden" name="action" value="coupon">
        <input class="form-control" name="code" placeholder="Coupon code" style="text-transform:uppercase"><button class="btn btn-outline-brand">Apply</button></form>
      <div class="small text-muted mb-3">Try: <?php foreach ($avail as $c): ?><span class="coupon-chip me-1" title="<?= $c['type'] === 'percent' ? (float)$c['value'] . '% off' : money($c['value']) . ' off' ?>, min <?= money($c['min_order']) ?>"><?= e($c['code']) ?></span><?php endforeach; ?></div>
    <?php endif; ?>
    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Subtotal</span><span><?= money($t['subtotal']) ?></span></div>
    <?php if ($t['discount'] > 0): ?><div class="d-flex justify-content-between mb-1 text-success"><span>Discount</span><span>− <?= money($t['discount']) ?></span></div><?php endif; ?>
    <div class="d-flex justify-content-between mb-1"><span class="text-muted">GST (<?= TAX_RATE ?>%)</span><span><?= money($t['tax']) ?></span></div>
    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Delivery</span><span><?= $t['delivery'] > 0 ? money($t['delivery']) : '<span class="text-success">FREE</span>' ?></span></div>
    <?php if ($t['delivery'] > 0): ?><div class="small text-muted mb-1">Add <?= money(FREE_DELIVERY_ABOVE - $t['subtotal']) ?> more for free delivery</div><?php endif; ?>
    <div class="d-flex justify-content-between fs-5 fw-bold border-top pt-3 mt-2"><span>Total</span><span><?= money($t['total']) ?></span></div>
    <a href="checkout.php" class="btn btn-brand w-100 mt-3">Review &amp; checkout <i class="bi bi-arrow-right"></i></a>
  </div></div>
</div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
