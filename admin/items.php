<?php
require '_header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['delete'])) {
        $pdo->prepare("DELETE FROM food_items WHERE id=?")->execute([(int)$_POST['delete']]);
        flash('Item deleted.');
        redirect('admin/items.php');
    }
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? ''); $desc = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0); $cat = (int)($_POST['category_id'] ?? 0) ?: null;
    $avail = isset($_POST['is_available']) ? 1 : 0;
    $veg = ($_POST['is_veg'] ?? '1') === '1' ? 1 : 0;
    $img = upload_image('image');
    if ($name === '' || $price <= 0) { flash('Name and a positive price are required.', 'danger'); }
    elseif ($img === false) { flash('Image must be JPG/PNG/WEBP under 2 MB.', 'danger'); }
    else {
        if ($id) {
            $pdo->prepare("UPDATE food_items SET name=?,description=?,price=?,category_id=?,is_available=?,is_veg=? WHERE id=?")->execute([$name,$desc,$price,$cat,$avail,$veg,$id]);
            if ($img) $pdo->prepare("UPDATE food_items SET image=? WHERE id=?")->execute([$img, $id]);
        } else {
            $pdo->prepare("INSERT INTO food_items (name,description,price,category_id,is_available,is_veg,image) VALUES (?,?,?,?,?,?,?)")->execute([$name,$desc,$price,$cat,$avail,$veg,$img]);
        }
        flash('Item saved.');
    }
    redirect('admin/items.php');
}
$edit = null;
if (!empty($_GET['edit'])) { $s = $pdo->prepare("SELECT * FROM food_items WHERE id=?"); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch(); }
$cats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$items = $pdo->query("SELECT f.*, c.name AS cat FROM food_items f LEFT JOIN categories c ON c.id=f.category_id ORDER BY f.id DESC")->fetchAll();
?>
<h3 class="mb-3">Food Items</h3>
<form method="post" enctype="multipart/form-data" class="panel mb-4">
  <h6><?= $edit ? 'Edit item' : 'Add new item' ?></h6>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
  <div class="row g-2">
    <div class="col-md-4"><input class="form-control" name="name" placeholder="Name" value="<?= e($edit['name'] ?? '') ?>" required></div>
    <div class="col-md-2"><input type="number" step="0.01" min="0.01" class="form-control" name="price" placeholder="Price" value="<?= e($edit['price'] ?? '') ?>" required></div>
    <div class="col-md-3"><select class="form-select" name="category_id"><option value="0">No category</option>
      <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= ($edit['category_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><input type="file" class="form-control" name="image" accept="image/*"></div>
    <div class="col-md-9"><input class="form-control" name="description" placeholder="Description" value="<?= e($edit['description'] ?? '') ?>"></div>
    <div class="col-md-3 d-flex align-items-center gap-3">
      <select class="form-select form-select-sm" name="is_veg" style="width:auto"><option value="1" <?= ($edit['is_veg'] ?? 1) ? 'selected' : '' ?>>🟢 Veg</option><option value="0" <?= isset($edit['is_veg']) && !$edit['is_veg'] ? 'selected' : '' ?>>🔴 Non-veg</option></select>
      <div class="form-check"><input class="form-check-input" type="checkbox" name="is_available" id="av" <?= (!$edit || $edit['is_available']) ? 'checked' : '' ?>><label class="form-check-label" for="av">Available</label></div>
    </div>
  </div>
  <div class="mt-3"><button class="btn btn-brand"><?= $edit ? 'Update' : 'Add item' ?></button>
  <?php if ($edit): ?><a href="items.php" class="btn btn-link">Cancel</a><?php endif; ?></div>
</form>
<div class="table-card"><table class="table align-middle"><tr><th></th><th>Name</th><th>Category</th><th>Price</th><th>Available</th><th></th></tr>
<?php foreach ($items as $f): ?>
<tr><td><img class="thumb" src="<?= food_image($f['image']) ?>" alt=""></td><td><?= veg_mark($f['is_veg']) ?> <?= e($f['name']) ?></td><td><?= e($f['cat'] ?? '-') ?></td>
<td><?= money($f['price']) ?></td><td><span class="status <?= $f['is_available'] ? 'status-Delivered' : 'status-Cancelled' ?>"><?= $f['is_available'] ? 'Available' : 'Hidden' ?></span></td><td class="text-end">
  <a class="btn btn-sm btn-outline-brand" href="?edit=<?= $f['id'] ?>">Edit</a>
  <form method="post" class="d-inline" onsubmit="return confirm('Delete this item?')"><?= csrf_field() ?>
    <button class="btn btn-sm btn-outline-danger" name="delete" value="<?= $f['id'] ?>">Delete</button></form></td></tr>
<?php endforeach; ?></table></div>
<?php require '_footer.php'; ?>
