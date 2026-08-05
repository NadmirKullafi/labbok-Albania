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
<?php /* Layout flex-col + mt-auto për butonin — kur emrat e produkteve kanë gjatësi
         të ndryshme (1 vs 2 rreshta), çmimet dhe butonat "Shto në shportë" duhet të
         bien në të njëjtën vijë horizontale në gjithë rreshtin. */ ?>
<article class="product-card group flex flex-col h-full">
  <div class="relative bg-mist overflow-hidden" style="aspect-ratio:4/5;">
    <?php /* Zemra e wishlist lart-DJATHTAS mbi foton, me e vogel. Jashte <a>-se
             se produktit qe klikimi mbi te te mos hape faqen. */ ?>
    <form method="post" action="<?= url('/wishlist.php') ?>" class="absolute top-2 right-2 z-20">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="toggle">
      <input type="hidden" name="product_id" value="<?= h($p['id']) ?>">
      <input type="hidden" name="back" value="<?= h($back) ?>">
      <button aria-label="Të preferuarat" title="<?= $saved ? 'Hiq nga të preferuarat' : 'Shto te të preferuarat' ?>"
              class="w-7 h-7 flex items-center justify-center rounded-full bg-white/90 hover:bg-white shadow-sm backdrop-blur transition-colors <?= $saved ? 'text-sale' : 'text-ink/60 hover:text-sale' ?>">
        <?php if ($saved): ?>
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-3.5 h-3.5"><path fill-rule="evenodd" d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" clip-rule="evenodd"/></svg>
        <?php else: ?>
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3.5 h-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
        <?php endif; ?>
      </button>
    </form>
    <a href="<?= url('/product.php?id=' . urlencode($p['id'])) ?>" class="block h-full">
      <?php /* Badge-et kthehen lart-MAJTAS tani qe zemra shkoi ne krahun tjeter. */ ?>
      <?php if ($badge): ?>
        <span class="absolute top-3 left-3 z-10 bg-white/90 px-2 py-1 text-ink text-[9px] uppercase tracking-[0.14em] font-semibold"><?= h($badge) ?></span>
      <?php endif; ?>
      <?php if (!empty($p['is_exclusive'])): ?>
        <span class="absolute <?= $badge ? 'top-11' : 'top-3' ?> left-3 z-10 text-gold text-[9px] uppercase tracking-[0.12em] font-semibold">Exclusive</span>
      <?php endif; ?>
      <?php if (!empty($p['img'])): ?>
        <img loading="lazy" decoding="async" src="<?= h(img_url($p['img'])) ?>" alt="<?= h($p['name']) ?>" class="w-full h-full object-cover">
      <?php endif; ?>
    </a>
  </div>
  <div class="pt-4 flex flex-col flex-1">
    <?php if (!empty($p['category_name'])): ?>
      <p class="text-[10px] uppercase tracking-[0.16em] text-ink/40 mb-1"><?= h($p['category_name']) ?></p>
    <?php endif; ?>
    <?php /* min-h fikson lartësinë e titullit sa 2 rreshta (14px × 1.375 × 2 ≈ 40px), ndaj
             një produkt me emër 1-rreshtësh ruan të njëjtin bosht si ai me 2 rreshta. */ ?>
    <?php /* Zemra tani ndodhet mbi foton (lart-majtas), ndaj rreshti i titullit
             nuk ka me nevoje per kolonen e djathte. */ ?>
    <div class="min-h-[40px]">
      <h3 class="text-[14px] font-medium text-ink leading-snug">
        <a href="<?= url('/product.php?id=' . urlencode($p['id'])) ?>" class="hover:opacity-60 transition-opacity"><?= h($p['name']) ?></a>
      </h3>
    </div>
    <p class="text-[13px] mt-1 text-ink/70">
      <?php if (!empty($p['is_on_offer']) && !empty($p['old_price'])): ?>
        <span class="text-sale font-medium"><?= money($p['price']) ?></span>
        <span class="line-through ml-2 text-ink/40"><?= money($p['old_price']) ?></span>
      <?php else: ?>
        <span><?= money($p['price']) ?></span>
      <?php endif; ?>
    </p>
    <?php /* mt-auto: shtyn butonin te fundi i kartelës kudo, edhe kur teksti i mësipërm
             është më i shkurtër. Kështu butonat "Shto në shportë" të gjitha kartelave
             në rresht bien në të njëjtën vijë. */ ?>
    <form method="post" action="<?= url('/shop.php') ?>" class="mt-auto pt-3">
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
