<?php
require_once __DIR__ . '/../includes/functions.php';
require_delivery();
$me = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $oid = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'accept') {
        // Atomic: only one partner can take an order
        $st = $pdo->prepare("UPDATE orders SET delivery_id=?, status='Out for Delivery' WHERE id=? AND status='Preparing' AND delivery_id IS NULL");
        $st->execute([$me, $oid]);
        flash($st->rowCount() ? "Order #$oid accepted. Deliver it safely!" : 'Sorry, that order was already taken.', $st->rowCount() ? 'success' : 'warning');
    } elseif (($_POST['action'] ?? '') === 'complete') {
        $st = $pdo->prepare("SELECT id FROM orders WHERE id=? AND delivery_id=? AND status='Out for Delivery'");
        $st->execute([$oid, $me]);
        if ($st->fetch()) { set_order_status($pdo, $oid, 'Delivered'); flash("Order #$oid marked as delivered. Great job!"); }
    }
    redirect('delivery/index.php');
}

$pageTitle = 'Delivery dashboard';
require __DIR__ . '/../includes/header.php';
$itSt = $pdo->prepare("SELECT food_name, quantity FROM order_items WHERE order_id=?");
$fetch = function ($sql, $args = []) use ($pdo) { $s = $pdo->prepare($sql); $s->execute($args); return $s->fetchAll(); };
$available = $fetch("SELECT o.*, u.name AS cust FROM orders o JOIN users u ON u.id=o.user_id WHERE o.status='Preparing' AND o.delivery_id IS NULL ORDER BY o.id");
$active    = $fetch("SELECT o.*, u.name AS cust FROM orders o JOIN users u ON u.id=o.user_id WHERE o.status='Out for Delivery' AND o.delivery_id=? ORDER BY o.id", [$me]);
$done      = $fetch("SELECT o.*, u.name AS cust FROM orders o JOIN users u ON u.id=o.user_id WHERE o.status='Delivered' AND o.delivery_id=? ORDER BY o.delivered_at DESC LIMIT 8", [$me]);
$totalDone = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE delivery_id=? AND status='Delivered'"); $totalDone->execute([$me]); $totalDone = $totalDone->fetchColumn();

function order_card($o, $itSt, $buttons, $pdo) {
    $itSt->execute([$o['id']]); $its = $itSt->fetchAll();
    $collect = ($o['payment_method'] === 'Cash on Delivery' && $o['payment_status'] !== 'Paid');
    ?>
    <div class="card deliv-card mb-3"><div class="card-body">
      <div class="d-flex justify-content-between flex-wrap gap-2">
        <div><strong>Order #<?= $o['id'] ?></strong> · <?= e($o['cust']) ?><br>
          <small class="text-muted"><i class="bi bi-geo-alt"></i> <?= e($o['address']) ?><br><i class="bi bi-telephone"></i> <?= e($o['phone']) ?></small></div>
        <div class="text-end"><div class="fs-5 fw-bold"><?= money($o['total']) ?></div>
          <?php if ($collect): ?><span class="pay-pill pay-Unpaid">Collect cash</span><?php else: ?><span class="pay-pill pay-Paid">Already paid</span><?php endif; ?></div>
      </div>
      <div class="small mt-2 text-muted"><?php foreach ($its as $it) echo e($it['food_name']) . ' × ' . $it['quantity'] . ' &nbsp;·&nbsp; '; ?></div>
      <?= $buttons ?>
    </div></div>
    <?php
}
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h2 class="mb-0"><i class="bi bi-bicycle"></i> Delivery dashboard</h2>
  <span class="panel py-2 px-3">Delivered so far: <strong><?= $totalDone ?></strong></span>
</div>
<div class="row g-4">
  <div class="col-lg-6">
    <h5 class="mb-3">Available orders <span class="badge bg-warning text-dark"><?= count($available) ?></span></h5>
    <?php foreach ($available as $o) order_card($o, $itSt, '<form method="post" class="mt-3">' . csrf_field() . '<input type="hidden" name="id" value="' . $o['id'] . '"><input type="hidden" name="action" value="accept"><button class="btn btn-brand btn-sm"><i class="bi bi-check2-circle"></i> Accept order</button></form>', $pdo); ?>
    <?php if (!$available): ?><div class="panel text-muted text-center py-4">No orders waiting. Orders appear here once the kitchen marks them <b>Preparing</b>.</div><?php endif; ?>
  </div>
  <div class="col-lg-6">
    <h5 class="mb-3">My active deliveries <span class="badge bg-primary"><?= count($active) ?></span></h5>
    <?php foreach ($active as $o) order_card($o, $itSt, '<form method="post" class="mt-3 d-flex gap-2">' . csrf_field() . '<input type="hidden" name="id" value="' . $o['id'] . '"><input type="hidden" name="action" value="complete"><button class="btn btn-success btn-sm" onclick="return confirm(\'Mark this order as delivered?\')"><i class="bi bi-box-seam"></i> Mark delivered</button><a class="btn btn-outline-secondary btn-sm" href="../order.php?id=' . $o['id'] . '">Details</a></form>', $pdo); ?>
    <?php if (!$active): ?><div class="panel text-muted text-center py-4">You have no active deliveries.</div><?php endif; ?>
    <h5 class="mb-3 mt-4">Recently completed</h5>
    <?php foreach ($done as $o): ?>
      <div class="panel py-2 mb-2 d-flex justify-content-between small"><span>#<?= $o['id'] ?> · <?= e($o['cust']) ?></span><span class="text-muted"><?= e($o['delivered_at']) ?></span><strong><?= money($o['total']) ?></strong></div>
    <?php endforeach; ?>
    <?php if (!$done): ?><p class="text-muted small">Nothing completed yet.</p><?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
