<?php
require '_header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    if (isset($_POST['delete'])) {
        $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([(int)$_POST['delete']]);
        flash('Category deleted.');
    } elseif ($name !== '') {
        try {
            if (!empty($_POST['id'])) $pdo->prepare("UPDATE categories SET name=? WHERE id=?")->execute([$name, (int)$_POST['id']]);
            else $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$name]);
            flash('Category saved.');
        } catch (PDOException $e) { flash('That category already exists.', 'danger'); }
    }
    redirect('admin/categories.php');
}
$edit = null;
if (!empty($_GET['edit'])) { $s = $pdo->prepare("SELECT * FROM categories WHERE id=?"); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch(); }
$cats = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM food_items f WHERE f.category_id=c.id) AS cnt FROM categories c ORDER BY name")->fetchAll();
?>
<h3 class="mb-3">Categories</h3>
<form method="post" class="row g-2 mb-4">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
  <div class="col-md-4"><input class="form-control" name="name" placeholder="Category name" value="<?= e($edit['name'] ?? '') ?>" required></div>
  <div class="col-auto"><button class="btn btn-brand"><?= $edit ? 'Update' : 'Add' ?></button>
  <?php if ($edit): ?><a href="categories.php" class="btn btn-link">Cancel</a><?php endif; ?></div>
</form>
<div class="table-card"><table class="table align-middle"><tr><th>Name</th><th>Items</th><th></th></tr>
<?php foreach ($cats as $c): ?>
<tr><td><?= e($c['name']) ?></td><td><?= $c['cnt'] ?></td><td class="text-end">
  <a class="btn btn-sm btn-outline-brand" href="?edit=<?= $c['id'] ?>">Edit</a>
  <form method="post" class="d-inline" onsubmit="return confirm('Delete this category?')"><?= csrf_field() ?>
    <button class="btn btn-sm btn-outline-danger" name="delete" value="<?= $c['id'] ?>">Delete</button></form></td></tr>
<?php endforeach; ?></table></div>
<?php require '_footer.php'; ?>
