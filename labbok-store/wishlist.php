<?php
require __DIR__ . '/app.php';

// AJAX star-toggle (fetch POST with X-Requested-With) — no CSRF page reload needed,
// but we still require the session CSRF token in the body for safety.
$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'toggle') {
        $pid = (string) ($_POST['product_id'] ?? '');
        $saved = $pid !== '' ? wishlist_toggle($pid) : false;
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'saved' => $saved, 'count' => wishlist_count()]);
            exit;
        }
        flash($saved ? 'U shtua te të preferuarat.' : 'U hoq nga të preferuarat.');
        redirect($_POST['back'] ?? '/wishlist.php');
    }
}

$items = wishlist_items();
$rows = [];
if ($items) {
    $in = implode(',', array_fill(0, count($items), '?'));
    $stmt = db()->prepare(
        'SELECT p.id, p.name, p.price, p.old_price, p.is_on_offer, p.stock_qty,
                (SELECT url FROM ' . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img
         FROM ' . tbl('products') . " p WHERE p.id IN ($in) AND p.is_published = 1"
    );
    $stmt->execute($items);
    $rows = $stmt->fetchAll();
}

$pageTitle = 'Të preferuarat';
require __DIR__ . '/partials/header.php';
?>

<div class="border-b border-line bg-white">
  <div class="max-w-[1400px] mx-auto px-6 py-8 flex items-end justify-between">
    <div>
      <p class="text-[11px] uppercase tracking-[0.15em] text-ink/40 mb-1">Ruajtura</p>
      <h1 class="font-serif font-light text-[2rem] text-ink leading-none">Të preferuarat</h1>
    </div>
    <span class="text-[12px] text-ink/40"><?= count($rows) ?> produkt<?= count($rows) === 1 ? '' : 'e' ?></span>
  </div>
</div>

<div class="max-w-[1400px] mx-auto px-6 py-14">
  <?php if (!$rows): ?>
    <div class="text-center py-16">
      <p class="text-[15px] text-ink/50 mb-6">S'ke asnjë produkt të ruajtur ende. Kliko ♥ te çdo produkt për ta shtuar këtu.</p>
      <a href="<?= url('/shop.php') ?>" class="inline-block px-8 py-3.5 border border-ink text-[11px] uppercase tracking-[0.12em] font-semibold hover:bg-ink hover:text-white transition-colors">
        Eksploro dyqanin
      </a>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-12">
      <?php foreach ($rows as $p): ?>
        <article class="product-card group">
          <a href="<?= url('/product.php?id=' . urlencode($p['id'])) ?>" class="block overflow-hidden bg-mist relative" style="aspect-ratio:4/5;">
            <?php if ($p['img']): ?>
              <img src="<?= h(img_url($p['img'])) ?>" alt="<?= h($p['name']) ?>" class="w-full h-full object-cover">
            <?php endif; ?>
          </a>
          <div class="pt-4">
            <h3 class="text-[14px] font-medium text-ink leading-snug">
              <a href="<?= url('/product.php?id=' . urlencode($p['id'])) ?>" class="hover:opacity-60 transition-opacity"><?= h($p['name']) ?></a>
            </h3>
            <p class="text-[13px] mt-1 text-ink/70">
              <?php if ($p['is_on_offer'] && $p['old_price']): ?>
                <span class="text-sale font-medium"><?= money($p['price']) ?></span>
                <span class="line-through ml-2 text-ink/40"><?= money($p['old_price']) ?></span>
              <?php else: ?>
                <span><?= money($p['price']) ?></span>
              <?php endif; ?>
            </p>
            <div class="flex gap-2 mt-3">
              <form method="post" action="<?= url('/product.php?id=' . urlencode($p['id'])) ?>" class="flex-1">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= h($p['id']) ?>">
                <button class="w-full py-2.5 border border-ink text-[11px] uppercase tracking-[0.1em] font-semibold text-ink hover:bg-ink hover:text-white transition-colors">Shto në shportë</button>
              </form>
              <form method="post" action="<?= url('/wishlist.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="product_id" value="<?= h($p['id']) ?>">
                <input type="hidden" name="back" value="/wishlist.php">
                <button aria-label="Hiq nga të preferuarat" class="w-10 h-10 flex items-center justify-center border border-line text-sale hover:bg-sale hover:text-white transition-colors">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4"><path fill-rule="evenodd" d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" clip-rule="evenodd"/></svg>
                </button>
              </form>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/partials/footer.php';
