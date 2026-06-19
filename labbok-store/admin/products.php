<?php
require __DIR__ . '/../app.php';
require_role(['sales', 'admin', 'superadmin']);
require_csrf();

// Delete (admin/superadmin only)
if (($_POST['action'] ?? '') === 'delete') {
    if (!can_manage_catalog()) { http_response_code(403); die('Only admins can delete products.'); }
    $id = $_POST['id'] ?? '';
    $row = db()->prepare('SELECT name FROM ' . tbl('products') . ' WHERE id = ?');
    $row->execute([$id]);
    if ($name = $row->fetchColumn()) {
        db()->prepare('DELETE FROM ' . tbl('products') . ' WHERE id = ?')->execute([$id]);
        audit_log('delete', 'product', $id, ['name' => ['old' => $name, 'new' => null]]);
        flash('Product deleted.');
    }
    redirect('/admin/products.php');
}

$rows = db()->query(
    'SELECT p.id, p.name, p.price, p.old_price, p.is_on_offer, p.stock_qty, p.is_published,
            c.name AS category
     FROM ' . tbl('products') . ' p
     LEFT JOIN ' . tbl('categories') . ' c ON c.id = p.category_id
     ORDER BY p.created_at DESC'
)->fetchAll();

$pageTitle = 'Products';
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="max-w-6xl mx-auto px-5 py-8">
  <div class="flex items-center justify-between mb-6">
    <h1 class="font-serif text-3xl">Products <span class="text-ink/40 text-xl">(<?= count($rows) ?>)</span></h1>
    <?php if (can_manage_catalog()): ?>
      <a href="<?= url('/admin/product-edit.php') ?>" class="px-4 py-2 rounded-full bg-ink text-paper text-sm hover:bg-goldink">+ New product</a>
    <?php endif; ?>
  </div>

  <?php if (!can_manage_catalog()): ?>
    <p class="text-sm text-ink/60 mb-4">As Sales you can edit price, offers and stock. Creating or deleting products is restricted to admins.</p>
  <?php endif; ?>

  <div class="bg-white rounded-2xl border border-line overflow-hidden">
    <table class="w-full text-sm">
      <thead class="text-left text-ink/50 border-b border-line bg-paper/50">
        <tr><th class="px-4 py-3">Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $p): ?>
        <tr class="border-b border-line/60">
          <td class="px-4 py-3 font-medium"><?= h($p['name']) ?></td>
          <td class="text-ink/60"><?= h($p['category'] ?: '—') ?></td>
          <td>
            <?= money($p['price']) ?>
            <?php if ($p['is_on_offer'] && $p['old_price']): ?>
              <span class="text-ink/40 line-through text-xs"><?= money($p['old_price']) ?></span>
            <?php endif; ?>
          </td>
          <td class="<?= $p['stock_qty'] <= 0 ? 'text-red-600' : '' ?>"><?= (int) $p['stock_qty'] ?></td>
          <td><?= $p['is_published'] ? '<span class="text-green-700">Published</span>' : '<span class="text-ink/40">Hidden</span>' ?></td>
          <td class="px-4 text-right whitespace-nowrap">
            <a href="<?= url('/admin/product-edit.php?id=' . urlencode($p['id'])) ?>" class="text-goldink underline">Edit</a>
            <?php if (can_manage_catalog()): ?>
              <form method="post" class="inline" onsubmit="return confirm('Delete this product?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= h($p['id']) ?>">
                <button class="text-red-600 underline ml-2">Delete</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="6" class="px-4 py-6 text-ink/50">No products yet.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../partials/footer.php';
