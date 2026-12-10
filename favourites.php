<?php
require_once 'includes/functions.php';
require_login();
$uid = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $fid = (int)($_POST['id'] ?? 0);
    $has = $pdo->prepare("SELECT 1 FROM favourites WHERE user_id=? AND food_id=?"); $has->execute([$uid, $fid]);
    if ($has->fetchColumn()) {
        $pdo->prepare("DELETE FROM favourites WHERE user_id=? AND food_id=?")->execute([$uid, $fid]);
        flash('Removed from favourites.', 'secondary');
    } else {
        $ok = $pdo->prepare("SELECT id FROM food_items WHERE id=?"); $ok->execute([$fid]);
        if ($ok->fetch()) { $pdo->prepare("INSERT INTO favourites (user_id,food_id) VALUES (?,?)")->execute([$uid, $fid]); flash('Added to favourites ❤'); }
    }
    redirect(($_POST['back'] ?? '') ?: 'favourites.php');   // redirect() is always relative to this site
}

$pageTitle = 'My Favourites';
require 'includes/header.php';
$st = $pdo->prepare("SELECT f.*, c.name AS cat,
        (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.food_id=f.id) AS avg_rating,
        (SELECT COUNT(*) FROM reviews r WHERE r.food_id=f.id) AS rev_count
      FROM favourites fv JOIN food_items f ON f.id=fv.food_id LEFT JOIN categories c ON c.id=f.category_id
      WHERE fv.user_id=? ORDER BY f.name");
$st->execute([$uid]);
$items = $st->fetchAll();
?>
<h2 class="mb-4"><i class="bi bi-heart-fill text-danger"></i> My Favourites</h2>
<?php if (!$items): ?>
  <div class="panel text-center py-5"><div class="display-1">💔</div><h5>No favourites yet</h5><p class="text-muted">Tap the heart on any dish to save it here.</p><a href="index.php" class="btn btn-brand">Browse menu</a></div>
<?php endif; ?>
<div class="row g-4">
<?php foreach ($items as $f): ?>
  <div class="col-sm-6 col-lg-4 col-xl-3"><div class="card food-card h-100">
    <div class="img-wrap"><a href="food.php?id=<?= $f['id'] ?>"><img src="<?= food_image($f['image']) ?>" alt=""></a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $f['id'] ?>"><input type="hidden" name="back" value="favourites.php"><button class="heart-btn on" title="Remove"><i class="bi bi-heart-fill"></i></button></form>
      <span class="price-tag"><?= money($f['price']) ?></span></div>
    <div class="card-body d-flex flex-column">
      <h5 class="card-title d-flex align-items-center gap-2"><?= veg_mark($f['is_veg']) ?><?= e($f['name']) ?></h5>
      <div class="mb-2"><?php if ($f['rev_count']): ?><?= stars($f['avg_rating']) ?> <small class="text-muted"><?= $f['avg_rating'] ?></small><?php endif; ?></div>
      <form method="post" action="cart.php" class="mt-auto"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= $f['id'] ?>"><input type="hidden" name="back" value="favourites.php">
        <button class="btn btn-brand w-100"><i class="bi bi-bag-plus"></i> Add to cart</button></form>
    </div></div></div>
<?php endforeach; ?>
</div>
<?php require 'includes/footer.php'; ?>
