<?php
require '_header.php';
$days = (int)($_GET['days'] ?? 30);
if (!in_array($days, [7, 30, 90], true)) $days = 30;
$since = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
$q = function ($sql, $args = []) use ($pdo) { $s = $pdo->prepare($sql); $s->execute($args); return $s; };

// Sales = every order that was not cancelled
$sum = $q("SELECT COUNT(*) n, COALESCE(SUM(total),0) rev, COALESCE(AVG(total),0) avg FROM orders WHERE status<>'Cancelled' AND created_at>=?", [$since])->fetch();
$cancelled = $q("SELECT COUNT(*) FROM orders WHERE status='Cancelled' AND created_at>=?", [$since])->fetchColumn();
$disc = $q("SELECT COALESCE(SUM(discount),0) FROM orders WHERE status<>'Cancelled' AND created_at>=?", [$since])->fetchColumn();

$daily = $q("SELECT DATE(created_at) d, SUM(total) rev, COUNT(*) n FROM orders WHERE status<>'Cancelled' AND created_at>=? GROUP BY DATE(created_at)", [$since])->fetchAll(PDO::FETCH_UNIQUE);
$labels = $rev = $cnt = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days")); $labels[] = date('d M', strtotime($d));
    $rev[] = (float)($daily[$d]['rev'] ?? 0); $cnt[] = (int)($daily[$d]['n'] ?? 0);
}
$top = $q("SELECT oi.food_name, SUM(oi.quantity) qty, SUM(oi.quantity*oi.price) rev FROM order_items oi JOIN orders o ON o.id=oi.order_id
           WHERE o.status<>'Cancelled' AND o.created_at>=? GROUP BY oi.food_name ORDER BY qty DESC, rev DESC LIMIT 8", [$since])->fetchAll();
$byCat = $q("SELECT COALESCE(c.name,'Other') cat, SUM(oi.quantity*oi.price) rev FROM order_items oi JOIN orders o ON o.id=oi.order_id
             LEFT JOIN food_items f ON f.id=oi.food_id LEFT JOIN categories c ON c.id=f.category_id
             WHERE o.status<>'Cancelled' AND o.created_at>=? GROUP BY cat ORDER BY rev DESC", [$since])->fetchAll();
$byStatus = $q("SELECT status, COUNT(*) n FROM orders WHERE created_at>=? GROUP BY status", [$since])->fetchAll(PDO::FETCH_KEY_PAIR);
$byPay = $q("SELECT payment_method, COUNT(*) n FROM orders WHERE status<>'Cancelled' AND created_at>=? GROUP BY payment_method", [$since])->fetchAll(PDO::FETCH_KEY_PAIR);
$coupons = $q("SELECT coupon_code, COUNT(*) n, SUM(discount) d FROM orders WHERE coupon_code IS NOT NULL AND status<>'Cancelled' AND created_at>=? GROUP BY coupon_code ORDER BY n DESC", [$since])->fetchAll();
$rated = $q("SELECT f.name, ROUND(AVG(r.rating),1) a, COUNT(*) n FROM reviews r JOIN food_items f ON f.id=r.food_id GROUP BY f.id HAVING n>=1 ORDER BY a DESC, n DESC LIMIT 5")->fetchAll();
$partners = $q("SELECT u.name, COUNT(*) n FROM orders o JOIN users u ON u.id=o.delivery_id WHERE o.status='Delivered' AND o.created_at>=? GROUP BY u.id ORDER BY n DESC", [$since])->fetchAll();
$J = fn($v) => json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP);
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <h3 class="mb-0">Reports</h3>
  <div class="seg"><?php foreach ([7, 30, 90] as $d): ?><a class="<?= $days === $d ? 'active' : '' ?>" href="?days=<?= $d ?>">Last <?= $d ?> days</a><?php endforeach; ?></div>
</div>
<div class="row g-3 mb-4">
<?php foreach ([['Sales', money($sum['rev']), 'cash-coin'], ['Orders', $sum['n'], 'receipt'], ['Avg order value', money($sum['avg']), 'basket'], ['Discounts given', money($disc), 'ticket-perforated'], ['Cancelled', $cancelled, 'x-circle']] as [$l, $v, $ic]): ?>
  <div class="col-md-6 col-xl"><div class="card stat-card"><div class="card-body d-flex align-items-center gap-3"><div class="icon"><i class="bi bi-<?= $ic ?>"></i></div><div><div class="text-muted small"><?= $l ?></div><div class="fs-4 fw-bold"><?= e($v) ?></div></div></div></div></div>
<?php endforeach; ?>
</div>
<div class="row g-4 mb-4">
  <div class="col-lg-8"><div class="panel"><h6>Daily sales (₹) and orders</h6><canvas id="cSales" height="110"></canvas></div></div>
  <div class="col-lg-4"><div class="panel"><h6>Sales by category</h6><canvas id="cCat" height="220"></canvas></div></div>
</div>
<div class="row g-4 mb-4">
  <div class="col-lg-6"><div class="panel"><h6>Best-selling dishes (qty)</h6><canvas id="cTop" height="190"></canvas></div></div>
  <div class="col-lg-6"><div class="table-card"><h6 class="pt-3">Top dishes</h6><table class="table table-sm"><tr><th>Dish</th><th class="text-end">Qty</th><th class="text-end">Revenue</th></tr>
    <?php foreach ($top as $t): ?><tr><td><?= e($t['food_name']) ?></td><td class="text-end"><?= $t['qty'] ?></td><td class="text-end"><?= money($t['rev']) ?></td></tr><?php endforeach; ?>
    <?php if (!$top): ?><tr><td colspan="3" class="text-muted">No sales in this period.</td></tr><?php endif; ?></table></div></div>
</div>
<div class="row g-4">
  <div class="col-md-6 col-xl-3"><div class="panel h-100"><h6>Orders by status</h6><?php foreach ($byStatus as $s => $n): ?><div class="d-flex justify-content-between py-1"><span class="status <?= status_class($s) ?>"><?= e($s) ?></span><strong><?= $n ?></strong></div><?php endforeach; ?></div></div>
  <div class="col-md-6 col-xl-3"><div class="panel h-100"><h6>Payment methods</h6><?php foreach ($byPay as $s => $n): ?><div class="d-flex justify-content-between py-1"><span><?= e($s) ?></span><strong><?= $n ?></strong></div><?php endforeach; ?><?php if (!$byPay): ?><small class="text-muted">No data</small><?php endif; ?></div></div>
  <div class="col-md-6 col-xl-3"><div class="panel h-100"><h6>Coupon usage</h6><?php foreach ($coupons as $c): ?><div class="d-flex justify-content-between py-1"><span class="coupon-chip"><?= e($c['coupon_code']) ?></span><span><?= $c['n'] ?>× · <?= money($c['d']) ?></span></div><?php endforeach; ?><?php if (!$coupons): ?><small class="text-muted">No coupons used</small><?php endif; ?></div></div>
  <div class="col-md-6 col-xl-3"><div class="panel h-100"><h6>Top rated dishes</h6><?php foreach ($rated as $r): ?><div class="d-flex justify-content-between py-1"><span><?= e($r['name']) ?></span><span><?= stars($r['a']) ?> <small><?= $r['a'] ?></small></span></div><?php endforeach; ?><?php if (!$rated): ?><small class="text-muted">No reviews</small><?php endif; ?>
    <h6 class="mt-3">Deliveries by partner</h6><?php foreach ($partners as $p): ?><div class="d-flex justify-content-between py-1"><span><i class="bi bi-bicycle"></i> <?= e($p['name']) ?></span><strong><?= $p['n'] ?></strong></div><?php endforeach; ?><?php if (!$partners): ?><small class="text-muted">No deliveries</small><?php endif; ?></div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const orange = '#ff6b35', palette = ['#ff6b35','#1f2233','#ffb400','#1c9c3f','#5f259f','#0a84ff','#e53935'];
new Chart(document.getElementById('cSales'), { data: { labels: <?= $J($labels) ?>, datasets: [
  { type:'bar', label:'Sales (₹)', data: <?= $J($rev) ?>, backgroundColor: orange, borderRadius: 6, yAxisID:'y' },
  { type:'line', label:'Orders', data: <?= $J($cnt) ?>, borderColor:'#1f2233', backgroundColor:'#1f2233', tension:.3, yAxisID:'y1' } ] },
  options: { interaction:{mode:'index',intersect:false}, scales:{ y:{beginAtZero:true}, y1:{beginAtZero:true, position:'right', grid:{drawOnChartArea:false}, ticks:{precision:0}}, x:{ticks:{maxTicksLimit:10}} } } });
new Chart(document.getElementById('cCat'), { type:'doughnut', data:{ labels: <?= $J(array_column($byCat, 'cat')) ?>, datasets:[{ data: <?= $J(array_map('floatval', array_column($byCat, 'rev'))) ?>, backgroundColor: palette }] }, options:{ plugins:{legend:{position:'bottom'}} } });
new Chart(document.getElementById('cTop'), { type:'bar', data:{ labels: <?= $J(array_column($top, 'food_name')) ?>, datasets:[{ label:'Qty sold', data: <?= $J(array_map('intval', array_column($top, 'qty'))) ?>, backgroundColor: orange, borderRadius:6 }] }, options:{ indexAxis:'y', plugins:{legend:{display:false}}, scales:{x:{beginAtZero:true, ticks:{precision:0}}} } });
</script>
<?php require '_footer.php'; ?>
