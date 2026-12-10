<?php
require '_header.php';
$stats = [
  'Total orders'   => [$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(), 'receipt'],
  'Pending orders' => [$pdo->query("SELECT COUNT(*) FROM orders WHERE status='Pending'")->fetchColumn(), 'hourglass-split'],
  'Sales (excl. cancelled)' => [money($pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status<>'Cancelled'")->fetchColumn()), 'cash-coin'],
  'Customers'      => [$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(), 'people'],
  'Food items'     => [$pdo->query("SELECT COUNT(*) FROM food_items")->fetchColumn(), 'egg-fried'],
];
$recent = $pdo->query("SELECT o.*, u.name FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.id DESC LIMIT 5")->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-4"><h3 class="mb-0">Dashboard</h3><a href="reports.php" class="btn btn-outline-brand btn-sm"><i class="bi bi-graph-up-arrow"></i> Full reports</a></div>
<div class="row g-3 mb-4">
<?php foreach ($stats as $label => [$val, $icon]): ?>
  <div class="col-md-6 col-xl"><div class="card stat-card"><div class="card-body d-flex align-items-center gap-3"><div class="icon"><i class="bi bi-<?= $icon ?>"></i></div><div><div class="text-muted small"><?= e($label) ?></div><div class="fs-4 fw-bold"><?= e($val) ?></div></div></div></div></div>
<?php endforeach; ?>
</div>
<h5 class="mb-3">Recent orders</h5>
<div class="table-card"><table class="table"><tr><th>#</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr>
<?php foreach ($recent as $o): ?>
<tr><td><?= $o['id'] ?></td><td><?= e($o['name']) ?></td><td><?= money($o['total']) ?></td><td><span class="status <?= status_class($o['status']) ?>"><?= e($o['status']) ?></span></td><td><?= e($o['created_at']) ?></td></tr>
<?php endforeach; ?></table></div>
<?php require '_footer.php'; ?>
