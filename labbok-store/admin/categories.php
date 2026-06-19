<?php
require __DIR__ . '/../app.php';
require_role(['admin', 'superadmin']);   // create/delete categories = admin+
require_csrf();

$action = $_POST['action'] ?? '';

if ($action === 'create') {
    $name = trim($_POST['name'] ?? '');
    if ($name !== '') {
        $id = uuid();
        $slug = slugify($_POST['slug'] ?? '') ?: slugify($name);
        db()->prepare('INSERT INTO ' . tbl('categories') . ' (id,name,slug,sort_order) VALUES (?,?,?,?)')
            ->execute([$id, $name, $slug, (int) ($_POST['sort_order'] ?? 0)]);
        audit_log('insert', 'category', $id, ['name' => ['old' => null, 'new' => $name]]);
        flash('Category created.');
    }
    redirect('/admin/categories.php');
}

if ($action === 'update') {
    $id = $_POST['id'] ?? '';
    $cur = db()->prepare('SELECT * FROM ' . tbl('categories') . ' WHERE id = ?');
    $cur->execute([$id]);
    if ($old = $cur->fetch()) {
        $new = [
            'name' => trim($_POST['name'] ?? ''),
            'slug' => slugify($_POST['slug'] ?? '') ?: $old['slug'],
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        db()->prepare('UPDATE ' . tbl('categories') . ' SET name=?,slug=?,sort_order=?,is_active=? WHERE id=?')
            ->execute([$new['name'], $new['slug'], $new['sort_order'], $new['is_active'], $id]);
        $changes = diff_changes($old, $new, ['name', 'slug', 'sort_order', 'is_active']);
        if ($changes) audit_log('update', 'category', $id, $changes);
        flash('Category updated.');
    }
    redirect('/admin/categories.php');
}

if ($action === 'delete') {
    $id = $_POST['id'] ?? '';
    $cur = db()->prepare('SELECT name FROM ' . tbl('categories') . ' WHERE id = ?');
    $cur->execute([$id]);
    if ($name = $cur->fetchColumn()) {
        db()->prepare('DELETE FROM ' . tbl('categories') . ' WHERE id = ?')->execute([$id]);
        audit_log('delete', 'category', $id, ['name' => ['old' => $name, 'new' => null]]);
        flash('Category deleted. Products in it were left uncategorised.');
    }
    redirect('/admin/categories.php');
}

$rows = db()->query(
    'SELECT c.*, (SELECT COUNT(*) FROM ' . tbl('products') . ' p WHERE p.category_id = c.id) AS product_count
     FROM ' . tbl('categories') . ' c ORDER BY c.sort_order, c.name'
)->fetchAll();

$pageTitle = 'Categories';
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="max-w-4xl mx-auto px-5 py-8">
  <h1 class="font-serif text-3xl mb-6">Categories</h1>

  <form method="post" class="bg-white border border-line rounded-2xl p-5 mb-6 flex flex-wrap items-end gap-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <div class="flex-1 min-w-[180px]">
      <label class="block text-sm mb-1">New category name</label>
      <input name="name" required class="w-full px-3 py-2 rounded-lg border border-line focus:border-gold focus:outline-none">
    </div>
    <div class="w-24">
      <label class="block text-sm mb-1">Sort</label>
      <input name="sort_order" type="number" value="0" class="w-full px-3 py-2 rounded-lg border border-line focus:border-gold focus:outline-none">
    </div>
    <button class="px-4 py-2 rounded-full bg-ink text-paper text-sm hover:bg-goldink">Add</button>
  </form>

  <div class="space-y-2">
    <?php foreach ($rows as $c): ?>
      <div class="bg-white border border-line rounded-xl p-3 flex flex-wrap items-center gap-3">
        <form method="post" class="flex flex-wrap items-center gap-3 flex-1">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" value="<?= h($c['id']) ?>">
          <input name="name" value="<?= h($c['name']) ?>" class="flex-1 min-w-[160px] px-3 py-2 rounded-lg border border-line focus:border-gold focus:outline-none">
          <input name="slug" value="<?= h($c['slug']) ?>" class="w-40 px-3 py-2 rounded-lg border border-line text-sm text-ink/60 focus:border-gold focus:outline-none">
          <input name="sort_order" type="number" value="<?= (int) $c['sort_order'] ?>" class="w-16 px-2 py-2 rounded-lg border border-line">
          <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="is_active" value="1" <?= $c['is_active'] ? 'checked' : '' ?>> active</label>
          <span class="text-xs text-ink/40"><?= (int) $c['product_count'] ?> products</span>
          <button class="text-goldink underline text-sm">Save</button>
        </form>
        <form method="post" onsubmit="return confirm('Delete this category?')">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= h($c['id']) ?>">
          <button class="text-red-600 underline text-sm">Delete</button>
        </form>
      </div>
    <?php endforeach; ?>
    <?php if (!$rows): ?><p class="text-ink/50 text-sm">No categories yet.</p><?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../partials/footer.php';
