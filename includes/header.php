<?php require_once __DIR__ . '/functions.php'; $flash = flash(); $cur = basename($_SERVER['SCRIPT_NAME']); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'FoodHub') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg site-nav">
  <div class="container">
    <a class="navbar-brand" href="<?= BASE_URL ?>/index.php">🍴 Food<span>Hub</span></a>
    <button class="navbar-toggler border-0" data-bs-toggle="collapse" data-bs-target="#nav"><i class="bi bi-list fs-2"></i></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
        <li class="nav-item"><a class="nav-link <?= $cur === 'index.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">Menu</a></li>
        <?php if (is_logged_in()): ?>
          <?php if (is_admin()): ?><li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/index.php"><i class="bi bi-speedometer2"></i> Admin</a></li><?php endif; ?>
          <?php if (is_delivery()): ?><li class="nav-item"><a class="nav-link <?= $cur === 'index.php' && strpos($_SERVER['SCRIPT_NAME'], 'delivery') ? 'active' : '' ?>" href="<?= BASE_URL ?>/delivery/index.php"><i class="bi bi-bicycle"></i> Deliveries</a></li><?php endif; ?>
          <?php if (!is_delivery()): ?>
            <li class="nav-item"><a class="nav-link <?= $cur === 'orders.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/orders.php">My Orders</a></li>
            <li class="nav-item"><a class="nav-link <?= $cur === 'favourites.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/favourites.php"><i class="bi bi-heart-fill text-danger"></i> Favourites</a></li>
          <?php endif; ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><i class="bi bi-person-circle"></i> <?= e(explode(' ', $_SESSION['user']['name'])[0]) ?></a>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/profile.php"><i class="bi bi-gear"></i> Profile &amp; password</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link <?= $cur === 'login.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/login.php">Login</a></li>
          <li class="nav-item"><a class="nav-link <?= $cur === 'register.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/register.php">Register</a></li>
        <?php endif; ?>
        <?php if (!is_delivery()): ?>
        <li class="nav-item ms-lg-2"><a class="nav-link cart-pill" href="<?= BASE_URL ?>/cart.php"><i class="bi bi-bag-fill"></i> Cart <span class="badge rounded-pill"><?= cart_count() ?></span></a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4">
<?php if ($flash): ?><div class="alert alert-<?= e($flash[1]) ?> alert-dismissible fade show"><?= e($flash[0]) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
