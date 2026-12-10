<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$flash = flash();
$cur = basename($_SERVER['SCRIPT_NAME']);
$nav = ['index.php' => ['Dashboard','speedometer2'], 'categories.php' => ['Categories','tags'], 'items.php' => ['Food Items','egg-fried'], 'orders.php' => ['Orders','receipt'], 'coupons.php' => ['Coupons','ticket-perforated'], 'reports.php' => ['Reports','graph-up-arrow'], 'users.php' => ['Users','people']];
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin - FoodHub</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet"></head>
<body class="admin-body">
<div class="container-fluid"><div class="row">
<aside class="col-md-3 col-lg-2 admin-side">
  <a class="brand" href="index.php">🍴 Food<span>Hub</span> Admin</a>
  <nav class="nav flex-column">
  <?php foreach ($nav as $file => [$label, $icon]): ?>
    <a class="nav-link <?= $cur === $file ? 'active' : '' ?>" href="<?= $file ?>"><i class="bi bi-<?= $icon ?>"></i> <?= $label ?></a>
  <?php endforeach; ?>
  </nav>
  <hr class="border-secondary">
  <a class="nav-link" href="<?= BASE_URL ?>/index.php"><i class="bi bi-shop"></i> View site</a>
  <a class="nav-link" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
</aside>
<main class="col-md-9 col-lg-10 p-4">
<?php if ($flash): ?><div class="alert alert-<?= e($flash[1]) ?> alert-dismissible fade show"><?= e($flash[0]) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
