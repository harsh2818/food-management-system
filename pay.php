<?php
// DEMO payment page. No real money moves. To use Razorpay later, replace this file's POST handling with their Checkout flow.
require_once 'includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
$st->execute([$id, $_SESSION['user']['id']]);
$o = $st->fetch();
if (!$o || $o['payment_method'] !== 'UPI (Demo)' || $o['payment_status'] !== 'Unpaid' || $o['status'] === 'Cancelled') {
    flash('Nothing to pay for this order.', 'info'); redirect('orders.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $upi = trim($_POST['upi'] ?? '');
    if (!preg_match('/^[A-Za-z0-9._\-]{2,}@[A-Za-z]{2,}$/', $upi)) $error = 'Enter a valid UPI ID, for example name@upi';
    else {
        $ref = 'DEMO' . strtoupper(bin2hex(random_bytes(5)));
        $pdo->prepare("UPDATE orders SET payment_status='Paid', payment_ref=? WHERE id=? AND payment_status='Unpaid'")->execute([$ref, $id]);
        flash("Payment successful (demo). Reference $ref");
        redirect("order.php?id=$id");
    }
}
$pageTitle = 'Pay for order #' . $id;
require 'includes/header.php';
?>
<div class="upi-card">
  <div class="upi-head text-center">
    <div class="small opacity-75">DEMO PAYMENT · NO REAL MONEY</div>
    <div class="display-5 fw-bold my-1"><?= money($o['total']) ?></div>
    <div>Order #<?= $id ?> · FoodHub</div>
  </div>
  <div class="p-4">
    <div class="fake-qr mb-3"></div>
    <p class="text-center small text-muted">Scan with any UPI app, or enter a UPI ID below. This is a simulation for the project demo.</p>
    <?php if ($error): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
      <input class="form-control mb-3" name="upi" placeholder="yourname@upi" value="<?= e($_POST['upi'] ?? 'demo@upi') ?>" required>
      <button class="btn btn-brand w-100">Pay <?= money($o['total']) ?></button>
    </form>
    <a href="orders.php" class="d-block text-center mt-3 small">Pay later from My Orders</a>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
