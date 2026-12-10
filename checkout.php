<?php
require_once 'includes/functions.php';
require_login();
if (is_delivery() || is_admin()) { flash('Please use a customer account to place orders.', 'warning'); redirect(home_for_role($_SESSION['user']['role'])); }
$items = cart_items($pdo);
if (!$items) { flash('Your cart is empty.', 'warning'); redirect('cart.php'); }
[$t, $coupon] = cart_totals($pdo, $items);
$errors = [];
$methods = ['Cash on Delivery' => ['cash-coin', 'Pay when the food arrives'], 'UPI (Demo)' => ['phone', 'Demo UPI payment, no real money']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $address = trim($_POST['address'] ?? ''); $phone = trim($_POST['phone'] ?? '');
    $method = $_POST['payment'] ?? '';
    if (strlen($address) < 10) $errors[] = 'Please enter a full delivery address.';
    if (!preg_match('/^[0-9+\- ]{7,20}$/', $phone)) $errors[] = 'Enter a valid phone number.';
    if (!isset($methods[$method])) $errors[] = 'Choose a payment method.';
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO orders (user_id,subtotal,discount,tax,delivery_fee,total,coupon_code,address,phone,payment_method)
                           VALUES (?,?,?,?,?,?,?,?,?,?)")
                ->execute([$_SESSION['user']['id'], $t['subtotal'], $t['discount'], $t['tax'], $t['delivery'], $t['total'],
                           $coupon['code'] ?? null, $address, $phone, $method]);
            $oid = $pdo->lastInsertId();
            $ins = $pdo->prepare("INSERT INTO order_items (order_id,food_id,food_name,price,quantity) VALUES (?,?,?,?,?)");
            foreach ($items as $i) $ins->execute([$oid, $i['id'], $i['name'], $i['price'], $i['qty']]);
            $pdo->commit();
            unset($_SESSION['cart'], $_SESSION['coupon']);
            if ($method === 'UPI (Demo)') redirect("pay.php?id=$oid");
            flash("Order #$oid placed successfully! Pay cash on delivery.");
            redirect("order.php?id=$oid");
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Could not place the order. Please try again.';
        }
    }
}
$pageTitle = 'Checkout';
require 'includes/header.php';
?>
<h2 class="mb-4">Review your order</h2>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="panel mb-4">
      <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="mb-0">Items in this order</h5><a href="cart.php" class="small">Edit cart</a></div>
      <?php foreach ($items as $i): ?>
        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
          <span class="d-flex align-items-center gap-3"><img class="cart-img" style="width:52px;height:52px" src="<?= food_image($i['image']) ?>" alt="">
            <span><?= veg_mark($i['is_veg']) ?> <strong><?= e($i['name']) ?></strong><br><small class="text-muted"><?= money($i['price']) ?> × <?= $i['qty'] ?></small></span></span>
          <strong><?= money($i['subtotal']) ?></strong>
        </div>
      <?php endforeach; ?>
    </div>
    <form method="post" class="panel" id="checkoutForm">
      <?= csrf_field() ?>
      <h5 class="mb-3">Delivery details</h5>
      <label class="form-label">Delivery address</label>
      <textarea class="form-control mb-2" name="address" rows="3" required><?= e($_POST['address'] ?? '') ?></textarea>
      <label class="form-label">Phone</label>
      <input class="form-control mb-3" name="phone" value="<?= e($_POST['phone'] ?? $_SESSION['user']['phone']) ?>" required>
      <h5 class="mb-3 mt-2">Payment method</h5>
      <?php foreach ($methods as $m => [$icon, $note]): ?>
        <label class="d-flex align-items-center gap-3 p-3 mb-2 rounded border" style="cursor:pointer">
          <input class="form-check-input mt-0" type="radio" name="payment" value="<?= e($m) ?>" <?= ($_POST['payment'] ?? 'Cash on Delivery') === $m ? 'checked' : '' ?>>
          <i class="bi bi-<?= $icon ?> fs-4 text-secondary"></i><span><strong><?= e($m) ?></strong><br><small class="text-muted"><?= e($note) ?></small></span>
        </label>
      <?php endforeach; ?>
      <button class="btn btn-brand w-100 mt-3">Place order · <?= money($t['total']) ?></button>
    </form>
  </div>
  <div class="col-lg-5"><div class="panel">
    <h5 class="mb-3">Bill details</h5>
    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Subtotal</span><span><?= money($t['subtotal']) ?></span></div>
    <?php if ($t['discount'] > 0): ?><div class="d-flex justify-content-between mb-1 text-success"><span>Discount <span class="coupon-chip"><?= e($coupon['code']) ?></span></span><span>− <?= money($t['discount']) ?></span></div><?php endif; ?>
    <div class="d-flex justify-content-between mb-1"><span class="text-muted">GST (<?= TAX_RATE ?>%)</span><span><?= money($t['tax']) ?></span></div>
    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Delivery</span><span><?= $t['delivery'] > 0 ? money($t['delivery']) : '<span class="text-success">FREE</span>' ?></span></div>
    <div class="d-flex justify-content-between fs-5 fw-bold border-top pt-3 mt-2"><span>Total</span><span><?= money($t['total']) ?></span></div>
  </div></div>
</div>
<?php require 'includes/footer.php'; ?>
