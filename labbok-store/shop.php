<?php
require __DIR__ . '/app.php';
require_csrf();

if (($_POST['action'] ?? '') === 'add') {
    cart_add($_POST['product_id'] ?? '', (int) ($_POST['qty'] ?? 1));
    flash('Added to cart.');
    redirect('/shop.php' . (!empty($_POST['cat']) ? '?cat=' . urlencode($_POST['cat']) : ''));
}

$cats = db()->query('SELECT id, name, slug FROM ' . tbl('categories') . ' WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
$catSlug = $_GET['cat'] ?? '';

$sql = 'SELECT p.id, p.name, p.price, p.old_price, p.is_on_offer, p.stock_qty,
               (SELECT url FROM ' . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img
        FROM ' . tbl('products') . ' p
        LEFT JOIN ' . tbl('categories') . ' c ON c.id = p.category_id
        WHERE p.is_published = 1';
$params = [];
if ($catSlug !== '') { $sql .= ' AND c.slug = ?'; $params[] = $catSlug; }
$sql .= ' ORDER BY p.name';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Shop';
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-6xl mx-auto px-5 py-10">
  <h1 class="font-serif text-4xl mb-6">Shop</h1>

  <div class="flex flex-wrap gap-2 mb-8">
    <a href="<?= url('/shop.php') ?>" class="px-3 py-1.5 rounded-full text-sm <?= $catSlug === '' ? 'bg-ink text-paper' : 'border border-line hover:border-gold' ?>">All</a>
    <?php foreach ($cats as $c): ?>
      <a href="<?= url('/shop.php?cat=' . urlencode($c['slug'])) ?>" class="px-3 py-1.5 rounded-full text-sm <?= $catSlug === $c['slug'] ? 'bg-ink text-paper' : 'border border-line hover:border-gold' ?>"><?= h($c['name']) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
    <?php foreach ($products as $p): ?>
      <article class="bg-white rounded-2xl border border-line overflow-hidden flex flex-col">
        <a href="<?= url('/product.php?id=' . urlencode($p['id'])) ?>" class="block aspect-square bg-paper">
          <?php if ($p['img']): ?><img src="<?= h(img_url($p['img'])) ?>" alt="<?= h($p['name']) ?>" class="w-full h-full object-cover"><?php endif; ?>
        </a>
        <div class="p-4 flex flex-col flex-1">
          <h3 class="font-serif text-lg leading-tight"><a href="<?= url('/product.php?id=' . urlencode($p['id'])) ?>" class="hover:text-goldink"><?= h($p['name']) ?></a></h3>
          <p class="mt-1 text-sm">
            <span class="<?= $p['is_on_offer'] ? 'text-goldink font-medium' : '' ?>"><?= money($p['price']) ?></span>
            <?php if ($p['is_on_offer'] && $p['old_price']): ?><span class="text-ink/40 line-through ml-1"><?= money($p['old_price']) ?></span><?php endif; ?>
          </p>
          <form method="post" class="mt-auto pt-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= h($p['id']) ?>">
            <input type="hidden" name="cat" value="<?= h($catSlug) ?>">
            <button class="w-full py-2 rounded-full bg-ink text-paper text-sm hover:bg-goldink transition <?= $p['stock_qty'] <= 0 ? 'opacity-40 pointer-events-none' : '' ?>">
              <?= $p['stock_qty'] <= 0 ? 'Sold out' : 'Add to cart' ?>
            </button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
    <?php if (!$products): ?><p class="text-ink/50">No products found.</p><?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php';
