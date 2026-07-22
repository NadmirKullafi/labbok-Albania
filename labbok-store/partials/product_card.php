<?php
/**
 * Storefront product card. Expects in scope:
 *   $p    — row with id, name, price, old_price, is_on_offer, stock_qty, img
 *           (optional: is_new, is_exclusive, is_bundle for corner badges)
 *   $wish — array of wishlisted product ids (optional)
 * app.php helpers (url/img_url/money/csrf_field/h) must be loaded.
 */
$wish = $wish ?? [];
$saved = in_array($p['id'], $wish, true);
$back = $_SERVER['REQUEST_URI'] ?? '/index.php';
if (BASE_URL !== '' && str_starts_with($back, BASE_URL)) { $back = substr($back, strlen(BASE_URL)); }
$badge = !empty($p['is_bundle']) ? 'Set' : (!empty($p['is_new']) ? 'I ri' : '');
?>
<article class="product-card group">
  <a href="<?= url('/product.php?id=' . urlencode($p['id'])) ?>" class="relative block overflow-hidden bg-mist" style="aspect-ratio:4/5;">
    <?php if ($badge): ?>
      <span class="absolute top-3 left-3 z-10 bg-white/90 px-2 py-1 text-ink text-[9px] uppercase tracking-[0.14em] font-semibold"><?= h($badge) ?></span>
    <?php endif; ?>
    <?php if (!empty($p['is_exclusive'])): ?>
      <span class="absolute top-3 right-3 z-10 text-gold text-[9px] uppercase tracking-[0.12em] font-semibold">Exclusive</span>
    <?php endif; ?>
    <?php if (!empty($p['img'])): ?>
      <img loading="lazy" decoding="async" src="<?= h(img_url($p['img'])) ?>" alt="<?= h($p['name']) ?>" class="w-full h-full object-cover">
    <?php endif; ?>
  </a>
  <div class="pt-4">
    <?php if (!empty($p['category_name'])): ?>
      <p class="text-[10px] uppercase tracking-[0.16em] text-ink/40 mb-1"><?= h($p['category_name']) ?></p>
    <?php endif; ?>
    <div class="flex items-start justify-between gap-2">
      <h3 class="text-[14px] font-medium text-ink leading-snug">
        <a href="<?= url('/product.php?id=' . urlencode($p['id'])) ?>" class="hover:opacity-60 transition-opacity"><?= h($p['name']) ?></a>
      </h3>
      <form method="post" action="<?= url('/wishlist.php') ?>" class="shrink-0">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="toggle">
        <input type="hidden" name="product_id" value="<?= h($p['id']) ?>">
        <input type="hidden" name="back" value="<?= h($back) ?>">
        <button aria-label="Të preferuarat" class="text-[15px] leading-none <?= $saved ? 'text-gold' : 'text-ink/25 hover:text-gold' ?> transition-colors">★</button>
      </form>
    </div>
    <p class="text-[13px] mt-1 text-ink/70">
      <?php if (!empty($p['is_on_offer']) && !empty($p['old_price'])): ?>
        <span class="text-sale font-medium"><?= money($p['price']) ?></span>
        <span class="line-through ml-2 text-ink/40"><?= money($p['old_price']) ?></span>
      <?php else: ?>
        <span><?= money($p['price']) ?></span>
      <?php endif; ?>
    </p>
    <form method="post" action="<?= url('/shop.php') ?>" class="mt-3">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="product_id" value="<?= h($p['id']) ?>">
      <button class="w-full py-2.5 border text-[11px] uppercase tracking-[0.1em] font-semibold transition-colors <?= ($p['stock_qty'] ?? 1) <= 0 ? 'border-line text-ink/30 cursor-default' : 'border-ink text-ink hover:bg-ink hover:text-white' ?>"
        <?= ($p['stock_qty'] ?? 1) <= 0 ? 'disabled' : '' ?>>
        <?= ($p['stock_qty'] ?? 1) <= 0 ? 'Shitur' : 'Shto në shportë' ?>
      </button>
    </form>
  </div>
</article>
