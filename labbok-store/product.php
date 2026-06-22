<?php
require __DIR__ . '/app.php';
require_csrf();

$id = $_GET['id'] ?? ($_POST['product_id'] ?? '');

if (($_POST['action'] ?? '') === 'add') {
    cart_add($id, (int) ($_POST['qty'] ?? 1));
    flash('Added to cart.');
    redirect('/cart.php');
}

$stmt = db()->prepare(
    'SELECT p.*, c.name AS category,
            (SELECT url FROM ' . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img
     FROM ' . tbl('products') . ' p LEFT JOIN ' . tbl('categories') . ' c ON c.id = p.category_id
     WHERE p.id = ? AND p.is_published = 1 LIMIT 1'
);
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) { http_response_code(404); $pageTitle = 'Not found'; require __DIR__ . '/partials/header.php'; echo '<div class="max-w-3xl mx-auto px-5 py-20 text-center text-ink/60">Product not found.</div>'; require __DIR__ . '/partials/footer.php'; exit; }

$pageTitle = $p['name'];
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-5xl mx-auto px-5 py-10 grid md:grid-cols-2 gap-10">
  <div class="aspect-square bg-white rounded-2xl border border-line overflow-hidden">
    <?php if ($p['img']): ?><img src="<?= h(img_url($p['img'])) ?>" alt="<?= h($p['name']) ?>" class="w-full h-full object-cover"><?php endif; ?>
  </div>
  <div>
    <?php if ($p['category']): ?><p class="text-goldink tracking-[0.2em] text-xs uppercase mb-2"><?= h($p['category']) ?></p><?php endif; ?>
    <h1 class="font-serif text-4xl mb-3"><?= h($p['name']) ?></h1>
    <p class="text-2xl mb-4">
      <span class="<?= $p['is_on_offer'] ? 'text-goldink' : '' ?>"><?= money($p['price']) ?></span>
      <?php if ($p['is_on_offer'] && $p['old_price']): ?><span class="text-ink/40 line-through text-lg ml-2"><?= money($p['old_price']) ?></span><?php endif; ?>
    </p>
    <?php if ($p['size']): ?><p class="text-sm text-ink/50 mb-4"><?= h($p['size']) ?></p><?php endif; ?>
    <?php if ($p['description']): ?><p class="text-ink/80 leading-relaxed mb-4"><?= nl2br(h($p['description'])) ?></p><?php endif; ?>
    <?php if ($p['ingredients']): ?><p class="text-sm text-ink/60 mb-6"><span class="font-medium">Ingredients:</span> <?= h($p['ingredients']) ?></p><?php endif; ?>

    <form method="post" class="flex items-center gap-3">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="product_id" value="<?= h($p['id']) ?>">
      <input name="qty" type="number" min="1" value="1" class="w-20 px-3 py-2.5 rounded-lg border border-line">
      <button class="px-6 py-2.5 rounded-full bg-ink text-paper hover:bg-goldink transition <?= $p['stock_qty'] <= 0 ? 'opacity-40 pointer-events-none' : '' ?>">
        <?= $p['stock_qty'] <= 0 ? 'Sold out' : 'Add to cart' ?>
      </button>
    </form>
    <p class="text-xs text-ink/40 mt-3"><?= $p['stock_qty'] > 0 ? (int) $p['stock_qty'] . ' in stock' : '' ?></p>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php';
