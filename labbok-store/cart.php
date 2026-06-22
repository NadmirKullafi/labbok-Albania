<?php
require __DIR__ . '/app.php';
require_csrf();

$action = $_POST['action'] ?? '';
if ($action === 'update') {
    foreach (($_POST['qty'] ?? []) as $pid => $q) { cart_set((string) $pid, (int) $q); }
    flash('Cart updated.');
    redirect('/cart.php');
}
if ($action === 'remove') { cart_remove($_POST['product_id'] ?? ''); flash('Item removed.'); redirect('/cart.php'); }

$items = cart_items();
$rows = [];
$subtotal = 0.0;
if ($items) {
    $ids = array_keys($items);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        'SELECT p.id, p.name, p.price, p.stock_qty,
                (SELECT url FROM ' . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img
         FROM ' . tbl('products') . " p WHERE p.id IN ($in)"
    );
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $p) {
        $qty = (int) $items[$p['id']];
        $line = (float) $p['price'] * $qty;
        $subtotal += $line;
        $rows[] = $p + ['qty' => $qty, 'line' => $line];
    }
}

$pageTitle = 'Cart';
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-3xl mx-auto px-5 py-10">
  <h1 class="font-serif text-4xl mb-6">Your cart</h1>

  <?php if (!$rows): ?>
    <p class="text-ink/60">Your cart is empty. <a href="<?= url('/shop.php') ?>" class="text-goldink underline">Browse the shop</a>.</p>
  <?php else: ?>
    <form method="post" class="bg-white border border-line rounded-2xl p-5">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <?php foreach ($rows as $r): ?>
        <div class="flex items-center gap-4 py-3 border-b border-line/60">
          <div class="w-16 h-16 rounded-lg bg-paper overflow-hidden shrink-0">
            <?php if ($r['img']): ?><img src="<?= h(img_url($r['img'])) ?>" class="w-full h-full object-cover" alt=""><?php endif; ?>
          </div>
          <div class="flex-1">
            <div class="font-medium"><?= h($r['name']) ?></div>
            <div class="text-sm text-ink/50"><?= money($r['price']) ?></div>
          </div>
          <input name="qty[<?= h($r['id']) ?>]" type="number" min="0" value="<?= $r['qty'] ?>" class="w-16 px-2 py-1.5 rounded-lg border border-line">
          <div class="w-28 text-right"><?= money($r['line']) ?></div>
        </div>
      <?php endforeach; ?>
      <div class="flex items-center justify-between mt-4">
        <button class="text-goldink underline text-sm">Update cart</button>
        <div class="text-lg">Subtotal: <span class="font-medium"><?= money($subtotal) ?></span></div>
      </div>
    </form>

    <div class="flex justify-end mt-6">
      <a href="<?= url('/checkout.php') ?>" class="px-6 py-3 rounded-full bg-ink text-paper hover:bg-goldink transition">Proceed to checkout →</a>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php';
