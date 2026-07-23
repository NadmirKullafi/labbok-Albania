<?php
require __DIR__ . '/app.php';
require_csrf();

$action = $_POST['action'] ?? '';
if ($action === 'update') {
    foreach (($_POST['qty'] ?? []) as $pid => $q) { cart_set((string) $pid, (int) $q); }
    flash('Shporta u përditësua.');
    redirect('/cart.php');
}
if ($action === 'remove') { cart_remove($_POST['product_id'] ?? ''); flash('Artikulli u hoq.'); redirect('/cart.php'); }

$items = cart_items();
$rows = [];
$subtotal = 0.0;
if ($items) {
    $ids = array_keys($items);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        'SELECT p.id, p.name, p.price, p.stock_qty,
                (SELECT url FROM ' . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img
         FROM ' . tbl('products') . " p WHERE p.id IN ($in) AND p.is_published = 1"
    );
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $p) {
        // Clamp to live stock and skip unpublished rows (the WHERE already excludes them),
        // so the cart subtotal, total, and free-shipping bar match checkout's authoritative
        // figures rather than over-counting hidden or out-of-stock items.
        $qty = min((int) $items[$p['id']], (int) $p['stock_qty']);
        if ($qty <= 0) { continue; }
        $line = (float) $p['price'] * $qty;
        $subtotal += $line;
        $rows[] = $p + ['qty' => $qty, 'line' => $line];
    }
}

$pageTitle = 'Shporta';
require __DIR__ . '/partials/header.php';
?>

<!-- Page header -->
<div class="border-b border-line bg-white">
  <div class="max-w-[1400px] mx-auto px-6 py-8">
    <h1 class="font-serif font-light text-[2rem] text-ink">Shporta juaj</h1>
  </div>
</div>

<div class="max-w-[1400px] mx-auto px-6 py-12">
  <?php if (!$rows): ?>
    <div class="text-center py-20">
      <p class="text-[15px] text-ink/50 mb-6">Shporta juaj është bosh.</p>
      <a href="<?= url('/shop.php') ?>" class="inline-block px-8 py-3.5 border border-ink text-[11px] uppercase tracking-[0.12em] font-semibold hover:bg-ink hover:text-white transition-colors">
        Shfleto dyqanin
      </a>
    </div>
  <?php else: ?>
    <div class="grid md:grid-cols-[1fr_320px] gap-12">

      <!-- Items -->
      <div>
        <form method="post" id="cartForm">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update">

          <div class="divide-y divide-line">
            <?php foreach ($rows as $r): ?>
              <div class="flex items-start gap-5 py-6">
                <!-- Image -->
                <a href="<?= url('/product.php?id=' . urlencode($r['id'])) ?>" class="shrink-0 w-24 aspect-square bg-mist overflow-hidden">
                  <?php if ($r['img']): ?>
                    <img src="<?= h(img_url($r['img'])) ?>" class="w-full h-full object-cover" alt="<?= h($r['name']) ?>">
                  <?php endif; ?>
                </a>
                <!-- Details -->
                <div class="flex-1 min-w-0">
                  <h3 class="text-[14px] font-medium text-ink leading-snug mb-1">
                    <a href="<?= url('/product.php?id=' . urlencode($r['id'])) ?>" class="hover:opacity-60 transition-opacity"><?= h($r['name']) ?></a>
                  </h3>
                  <p class="text-[13px] text-ink/50 mb-4"><?= money($r['price']) ?> secila</p>
                  <div class="flex items-center gap-3">
                    <div class="flex border border-line">
                      <button type="button" onclick="var i=this.nextElementSibling;if(+i.value>1){i.value=+i.value-1}" class="w-8 text-ink/50 hover:text-ink text-base">−</button>
                      <input name="qty[<?= h($r['id']) ?>]" type="number" min="0" value="<?= $r['qty'] ?>" class="w-10 text-center text-[13px] text-ink border-0 focus:outline-none">
                      <button type="button" onclick="var i=this.previousElementSibling;i.value=+i.value+1" class="w-8 text-ink/50 hover:text-ink text-base">+</button>
                    </div>
                    <form method="post" class="inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="remove">
                      <input type="hidden" name="product_id" value="<?= h($r['id']) ?>">
                      <button class="text-[11px] uppercase tracking-[0.08em] text-ink/40 hover:text-sale transition-colors">Hiq</button>
                    </form>
                  </div>
                </div>
                <!-- Line total -->
                <div class="shrink-0 text-[14px] font-medium text-ink"><?= money($r['line']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="pt-4">
            <button type="submit" class="text-[11px] uppercase tracking-[0.08em] text-ink/50 underline hover:text-ink transition-colors">Përditëso shportën</button>
          </div>
        </form>
      </div>

      <!-- Summary -->
      <div>
        <div class="border border-line p-6 sticky top-24">
          <h2 class="text-[12px] uppercase tracking-[0.1em] font-semibold text-ink mb-6">Përmbledhja e porosisë</h2>
          <?php
            $shipCart = shipping_for($subtotal);
            $freeT    = (float) setting('free_shipping_threshold', 0);
            $awayCart = ($freeT > 0 && $subtotal > 0 && $subtotal < $freeT) ? $freeT - $subtotal : 0;
            $pct      = $freeT > 0 ? min(100, (int) round($subtotal / $freeT * 100)) : 0;
          ?>
          <?php if ($freeT > 0 && $subtotal > 0): ?>
            <div class="mb-6">
              <?php if ($awayCart > 0): ?>
                <p class="text-[12px] text-ink/60 mb-2">Shto edhe <span class="font-semibold text-ink"><?= money($awayCart) ?></span> për <span class="text-goldink">transport falas</span>.</p>
              <?php else: ?>
                <p class="text-[12px] text-goldink mb-2 font-medium">✓ Ke fituar transport falas!</p>
              <?php endif; ?>
              <div class="h-1 bg-line overflow-hidden"><div class="h-full bg-gold transition-all duration-500" style="width:<?= $pct ?>%"></div></div>
            </div>
          <?php endif; ?>
          <div class="space-y-3 text-[14px] mb-6">
            <div class="flex justify-between text-ink/60">
              <span>Nëntotali</span><span><?= money($subtotal) ?></span>
            </div>
            <div class="flex justify-between text-ink/60">
              <span>Transporti</span><span><?= $shipCart > 0 ? money($shipCart) : 'Falas' ?></span>
            </div>
          </div>
          <div class="border-t border-line pt-4 flex justify-between text-[15px] font-semibold text-ink mb-6">
            <span>Totali</span><span><?= money($subtotal + $shipCart) ?></span>
          </div>
          <a href="<?= url('/checkout.php') ?>" class="block w-full py-4 bg-ink text-white text-center text-[12px] uppercase tracking-[0.12em] font-semibold hover:bg-ink/80 transition-colors">
            Vazhdo në arkëtim
          </a>
        </div>
      </div>

    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/partials/footer.php';
