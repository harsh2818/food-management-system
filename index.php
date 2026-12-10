<?php
$pageTitle = 'Menu - FoodHub';
require 'includes/header.php';

$cat  = (int)($_GET['cat'] ?? 0);
$q    = trim($_GET['q'] ?? '');
$veg = !empty($_GET['veg']) ? '1' : '';        // Veg switch
$nonveg = !empty($_GET['nonveg']) ? '1' : '';  // Non-veg switch (both on or both off = show everything)
$sort = in_array($_GET['sort'] ?? '', ['price_asc', 'price_desc', 'rating'], true) ? $_GET['sort'] : 'name';

$sql = "SELECT f.*, c.name AS cat,
          (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.food_id=f.id) AS avg_rating,
          (SELECT COUNT(*) FROM reviews r WHERE r.food_id=f.id) AS rev_count
        FROM food_items f LEFT JOIN categories c ON c.id=f.category_id WHERE f.is_available=1";
$args = [];
if ($cat)  { $sql .= " AND f.category_id=?"; $args[] = $cat; }
if ($veg xor $nonveg) { $sql .= " AND f.is_veg=?"; $args[] = $veg ? 1 : 0; }
if ($q !== '') { $sql .= " AND (f.name LIKE ? OR f.description LIKE ?)"; $args[] = "%$q%"; $args[] = "%$q%"; }
$sql .= [
  'name' => ' ORDER BY f.category_id, f.name', 'price_asc' => ' ORDER BY f.price ASC',
  'price_desc' => ' ORDER BY f.price DESC', 'rating' => ' ORDER BY avg_rating IS NULL, avg_rating DESC, rev_count DESC',
][$sort];
$st = $pdo->prepare($sql); $st->execute($args);
$items = $st->fetchAll();
$cats = $pdo->query("SELECT * FROM categories ORDER BY id")->fetchAll();
$best = bestseller_ids($pdo);
$favs = favourite_ids($pdo);
function url_with($over) { return '?' . http_build_query(array_filter(array_merge($_GET, $over), fn($v) => $v !== '' && $v !== 0 && $v !== null)); }
?>
<section class="hero">
  <h1>Hungry? Get tasty food<br>delivered to your door.</h1>
  <p class="mb-4">Fresh dishes from starters to desserts. Free delivery above <?= money(FREE_DELIVERY_ABOVE) ?>. Pay by UPI or cash on delivery.</p>
  <form class="search" method="get">
    <input type="hidden" name="cat" value="<?= $cat ?>"><input type="hidden" name="veg" value="<?= $veg ?>"><input type="hidden" name="nonveg" value="<?= $nonveg ?>">
    <input class="form-control" name="q" placeholder="Search for pizza, paneer, coffee..." value="<?= e($q) ?>">
    <button class="btn btn-brand"><i class="bi bi-search"></i> Search</button>
  </form>
</section>

<div class="pills">
  <a class="pill <?= !$cat ? 'active' : '' ?>" href="<?= url_with(['cat' => 0]) ?>">All</a>
  <?php foreach ($cats as $c): ?>
    <a class="pill <?= $cat == $c['id'] ? 'active' : '' ?>" href="<?= url_with(['cat' => $c['id']]) ?>"><?= e($c['name']) ?></a>
  <?php endforeach; ?>
</div>

<div class="filter-bar">
  <div class="d-flex flex-wrap gap-2">
    <a class="food-switch veg <?= $veg ? 'on' : '' ?>" href="<?= url_with(['veg' => $veg ? '' : '1']) ?>" role="switch" aria-checked="<?= $veg ? 'true' : 'false' ?>">
      <?= veg_mark(1) ?> <span>Veg</span><i class="knob"></i></a>
    <a class="food-switch nonveg <?= $nonveg ? 'on' : '' ?>" href="<?= url_with(['nonveg' => $nonveg ? '' : '1']) ?>" role="switch" aria-checked="<?= $nonveg ? 'true' : 'false' ?>">
      <?= veg_mark(0) ?> <span>Non-veg</span><i class="knob"></i></a>
  </div>
  <form method="get" class="d-flex align-items-center gap-2 ms-auto">
    <?php foreach (['q' => $q, 'cat' => $cat, 'veg' => $veg, 'nonveg' => $nonveg] as $k => $v): if ($v): ?><input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>"><?php endif; endforeach; ?>
    <label class="small text-muted text-nowrap mb-0">Sort by</label>
    <select class="form-select form-select-sm" name="sort" onchange="this.form.submit()" style="width:auto">
      <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Default</option>
      <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Top rated</option>
      <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
      <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
    </select>
  </form>
</div>

<div class="row g-4">
<?php foreach ($items as $f): $isFav = in_array($f['id'], $favs); ?>
  <div class="col-sm-6 col-lg-4 col-xl-3">
    <div class="card food-card h-100">
      <div class="img-wrap">
        <a href="food.php?id=<?= $f['id'] ?>"><img src="<?= food_image($f['image']) ?>" alt="<?= e($f['name']) ?>" loading="lazy"></a>
        <span class="cat-tag"><?= e($f['cat'] ?? 'Other') ?></span>
        <?php if (is_logged_in() && !is_delivery()): ?>
          <form method="post" action="favourites.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $f['id'] ?>"><input type="hidden" name="back" value="<?= e(current_page()) ?>">
            <button class="heart-btn <?= $isFav ? 'on' : '' ?>" title="Favourite"><i class="bi bi-heart<?= $isFav ? '-fill' : '' ?>"></i></button></form>
        <?php elseif (!is_logged_in()): ?>
          <a class="heart-btn" href="login.php" title="Log in to save favourites"><i class="bi bi-heart"></i></a>
        <?php endif; ?>
        <?php if (in_array($f['id'], $best)): ?><span class="best-badge"><i class="bi bi-fire"></i> Bestseller</span><?php endif; ?>
        <span class="price-tag"><?= money($f['price']) ?></span>
      </div>
      <div class="card-body d-flex flex-column">
        <h5 class="card-title d-flex align-items-center gap-2"><?= veg_mark($f['is_veg']) ?><a class="text-decoration-none text-reset" href="food.php?id=<?= $f['id'] ?>"><?= e($f['name']) ?></a></h5>
        <div class="mb-1"><?php if ($f['rev_count']): ?><?= stars($f['avg_rating']) ?> <small class="text-muted"><?= $f['avg_rating'] ?> (<?= $f['rev_count'] ?>)</small><?php else: ?><small class="text-muted">No ratings yet</small><?php endif; ?></div>
        <p class="desc flex-grow-1"><?= e($f['description']) ?></p>
        <?php if (!is_delivery()): ?>
        <form method="post" action="cart.php">
          <?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= $f['id'] ?>"><input type="hidden" name="back" value="<?= e(current_page()) ?>">
          <button class="btn btn-brand w-100"><i class="bi bi-bag-plus"></i> Add to cart</button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$items): ?><div class="text-center text-muted py-5"><div class="display-3">🔍</div><p>No items found. Try another search or filter.</p></div><?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
