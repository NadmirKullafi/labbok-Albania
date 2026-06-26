<?php
require __DIR__ . '/app.php';
require_csrf();

if (($_POST['action'] ?? '') === 'add') {
    cart_add($_POST['product_id'] ?? '', (int) ($_POST['qty'] ?? 1));
    flash('Added to cart.');
    redirect('/shop.php' . (!empty($_POST['cat']) ? '?cat=' . urlencode($_POST['cat']) : ''));
}

// categories with a published-product count each
$cats = db()->query(
    'SELECT c.id, c.name, c.slug,
            (SELECT COUNT(*) FROM ' . tbl('products') . ' p WHERE p.category_id = c.id AND p.is_published = 1) AS n
     FROM ' . tbl('categories') . ' c WHERE c.is_active = 1 ORDER BY c.sort_order, c.name'
)->fetchAll();
$totalCount = (int) db()->query('SELECT COUNT(*) FROM ' . tbl('products') . ' WHERE is_published = 1')->fetchColumn();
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

$activeName = 'All products';
foreach ($cats as $c) { if ($c['slug'] === $catSlug) { $activeName = $c['name']; break; } }

$pageTitle = 'Shop';
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-7xl mx-auto px-5 py-10">
  <div class="flex items-end justify-between mb-6 border-b border-line pb-4">
    <div>
      <h1 class="font-serif text-4xl"><?= h($activeName) ?></h1>
    </div>
    <span class="text-sm text-ink/50"><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?></span>
  </div>

  <!-- mobile: horizontal scrolling filter -->
  <div class="md:hidden -mx-5 px-5 mb-6 overflow-x-auto">
    <div class="flex gap-2 w-max pb-1">
      <a href="<?= url('/shop.php') ?>" class="px-3 py-1.5 rounded-full text-sm whitespace-nowrap <?= $catSlug === '' ? 'bg-ink text-paper' : 'border border-line' ?>">All</a>
      <?php foreach ($cats as $c): if (!$c['n']) continue; ?>
        <a href="<?= url('/shop.php?cat=' . urlencode($c['slug'])) ?>" class="px-3 py-1.5 rounded-full text-sm whitespace-nowrap <?= $catSlug === $c['slug'] ? 'bg-ink text-paper' : 'border border-line' ?>"><?= h($c['name']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="md:grid md:grid-cols-[210px_1fr] md:gap-10">
    <!-- desktop: vertical sidebar -->
    <aside class="hidden md:block">
      <div class="sticky top-24">
        <h2 class="text-xs uppercase tracking-[0.2em] text-ink/40 mb-3">Categories</h2>
        <nav class="flex flex-col text-sm">
          <a href="<?= url('/shop.php') ?>" class="group flex items-center justify-between py-2.5 border-b border-line/60 <?= $catSlug === '' ? 'text-goldink font-medium' : 'text-ink/70 hover:text-ink' ?>">
            <span>All products</span><span class="text-xs text-ink/35"><?= $totalCount ?></span>
          </a>
          <?php foreach ($cats as $c): if (!$c['n']) continue; ?>
            <a href="<?= url('/shop.php?cat=' . urlencode($c['slug'])) ?>" class="group flex items-center justify-between py-2.5 border-b border-line/60 <?= $catSlug === $c['slug'] ? 'text-goldink font-medium' : 'text-ink/70 hover:text-ink' ?>">
              <span><?= h($c['name']) ?></span><span class="text-xs text-ink/35"><?= (int) $c['n'] ?></span>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>
    </aside>

    <!-- product grid -->
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-5">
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
      <?php if (!$products): ?><p class="text-ink/50 col-span-full py-10 text-center">No products found.</p><?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php';
