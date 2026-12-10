<?php
require_once 'includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT f.*, c.name AS cat FROM food_items f LEFT JOIN categories c ON c.id=f.category_id WHERE f.id=?");
$st->execute([$id]);
$f = $st->fetch();
if (!$f) { flash('Dish not found.', 'warning'); redirect('index.php'); }
$uid = is_logged_in() ? $_SESSION['user']['id'] : 0;

// Submit / update a review (only customers who received this dish)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    require_login();
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    if (!can_review($pdo, $uid, $id)) flash('You can review a dish after it has been delivered to you.', 'warning');
    elseif ($rating < 1 || $rating > 5) flash('Please choose 1 to 5 stars.', 'danger');
    else {
        $pdo->prepare("INSERT INTO reviews (user_id,food_id,rating,comment) VALUES (?,?,?,?)
                       ON DUPLICATE KEY UPDATE rating=VALUES(rating), comment=VALUES(comment)")
            ->execute([$uid, $id, $rating, mb_substr($comment, 0, 500)]);
        flash('Thanks for your review!');
    }
    redirect("food.php?id=$id");
}

$pageTitle = $f['name'] . ' - FoodHub';
require 'includes/header.php';
$sum = $pdo->prepare("SELECT ROUND(AVG(rating),1) a, COUNT(*) n FROM reviews WHERE food_id=?"); $sum->execute([$id]); $sum = $sum->fetch();
$rv = $pdo->prepare("SELECT r.*, u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.food_id=? ORDER BY r.created_at DESC");
$rv->execute([$id]); $reviews = $rv->fetchAll();
$mine = null; foreach ($reviews as $r) if ($r['user_id'] == $uid) $mine = $r;
$eligible = $uid && !is_admin() && can_review($pdo, $uid, $id);
$isFav = in_array($id, favourite_ids($pdo));
?>
<a href="index.php" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Back to menu</a>
<div class="row g-4 mt-1">
  <div class="col-md-5"><div class="card food-card"><div class="img-wrap">
    <img src="<?= food_image($f['image']) ?>" alt="<?= e($f['name']) ?>" style="height:340px">
    <?php if (in_array($id, bestseller_ids($pdo))): ?><span class="best-badge"><i class="bi bi-fire"></i> Bestseller</span><?php endif; ?>
  </div></div></div>
  <div class="col-md-7">
    <span class="badge bg-secondary"><?= e($f['cat'] ?? 'Other') ?></span>
    <h2 class="mt-2 d-flex align-items-center gap-2"><?= veg_mark($f['is_veg']) ?> <?= e($f['name']) ?></h2>
    <div class="mb-3"><?php if ($sum['n']): ?><?= stars($sum['a']) ?> <strong><?= $sum['a'] ?></strong> <span class="text-muted">(<?= $sum['n'] ?> review<?= $sum['n'] > 1 ? 's' : '' ?>)</span><?php else: ?><span class="text-muted">No reviews yet</span><?php endif; ?></div>
    <p class="text-muted"><?= e($f['description']) ?></p>
    <div class="fs-3 fw-bold mb-3"><?= money($f['price']) ?></div>
    <?php if (!is_delivery()): ?>
    <div class="d-flex gap-2">
      <form method="post" action="cart.php"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="back" value="food.php?id=<?= $id ?>">
        <button class="btn btn-brand" <?= $f['is_available'] ? '' : 'disabled' ?>><i class="bi bi-bag-plus"></i> <?= $f['is_available'] ? 'Add to cart' : 'Unavailable' ?></button></form>
      <?php if (is_logged_in()): ?>
      <form method="post" action="favourites.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="back" value="food.php?id=<?= $id ?>">
        <button class="btn btn-outline-danger"><i class="bi bi-heart<?= $isFav ? '-fill' : '' ?>"></i> <?= $isFav ? 'Saved' : 'Save' ?></button></form>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="panel mt-4">
  <h5 class="mb-3">Reviews</h5>
  <?php if ($eligible): ?>
  <form method="post" class="mb-4 p-3 rounded" style="background:#fff8f3">
    <?= csrf_field() ?>
    <div class="fw-semibold mb-1"><?= $mine ? 'Update your review' : 'Rate this dish' ?></div>
    <div class="rate-input">
      <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" name="rating" id="r<?= $i ?>" value="<?= $i ?>" <?= ($mine['rating'] ?? 0) == $i ? 'checked' : '' ?> required><label for="r<?= $i ?>" title="<?= $i ?> stars"><i class="bi bi-star-fill"></i></label><?php endfor; ?>
    </div>
    <textarea class="form-control my-2" name="comment" rows="2" maxlength="500" placeholder="Share your experience (optional)"><?= e($mine['comment'] ?? '') ?></textarea>
    <button class="btn btn-brand btn-sm">Submit review</button>
  </form>
  <?php elseif (!$uid): ?><p class="small text-muted"><a href="login.php">Log in</a> and order this dish to leave a review.</p>
  <?php elseif (!is_admin()): ?><p class="small text-muted">You can review this dish once an order containing it has been delivered.</p><?php endif; ?>
  <?php foreach ($reviews as $r): ?>
    <div class="review"><div class="d-flex justify-content-between"><strong><?= e($r['name']) ?></strong><small class="text-muted"><?= e(substr($r['created_at'], 0, 10)) ?></small></div>
      <?= stars($r['rating']) ?><?php if ($r['comment']): ?><div class="text-muted small mt-1"><?= e($r['comment']) ?></div><?php endif; ?></div>
  <?php endforeach; ?>
  <?php if (!$reviews): ?><p class="text-muted mb-0">Be the first to review this dish.</p><?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
