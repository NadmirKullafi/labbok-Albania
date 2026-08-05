<?php
require __DIR__ . '/app.php';

$schemaOk = true;
$featured = $shopByCategory = $concerns = $locations = [];
$wish = wishlist_items();

try {
    // ── Featured carousel ────────────────────────────────────────────────
    // One ranked query replaces the old New/Offers/Bundles/Exclusive grids.
    // rank 0 pins an Online Exclusive *bundle* to the first slot; if none
    // exists a plain exclusive leads instead. stock_qty > 0 hides sold-out
    // products from the homepage only — shop.php still lists them.
    $featured = db()->query(
        'SELECT p.id, p.name, p.price, p.old_price, p.is_on_offer, p.is_new,
                p.is_exclusive, p.is_bundle, p.stock_qty,
                c.name AS category_name,
                /* The carousel deliberately does NOT default to the primary image. Primaries
                   are transparent cutouts, which suit the shop grid but leave this band
                   looking bare; the gallery holds the brand\'s original styled photography.
                   BUT part of that gallery was imported at 240px, so picking a styled shot
                   blindly upscaled five of twelve featured products to card size. Take the
                   LARGEST styled shot, and only if it clears 700px — otherwise the primary,
                   which is 900-1600px. Styling never costs sharpness. */
                COALESCE(
                  (SELECT i.url FROM ' . tbl('product_images') . ' i
                    WHERE i.product_id = p.id AND i.is_primary = 0
                      AND GREATEST(COALESCE(i.width, 0), COALESCE(i.height, 0)) >= 700
                    ORDER BY GREATEST(i.width, i.height) DESC, i.sort_order LIMIT 1),
                  (SELECT i.url FROM ' . tbl('product_images') . ' i
                    WHERE i.product_id = p.id ORDER BY i.is_primary DESC LIMIT 1)
                ) AS img,
                CASE WHEN p.is_exclusive = 1 AND p.is_bundle = 1 THEN 0
                     WHEN p.is_exclusive = 1 THEN 1
                     WHEN p.is_bundle = 1    THEN 2
                     WHEN p.is_on_offer = 1 AND p.old_price IS NOT NULL THEN 3
                     WHEN p.is_new = 1       THEN 4
                     ELSE 5 END AS sort_rank
           FROM ' . tbl('products') . ' p
           LEFT JOIN ' . tbl('categories') . ' c ON c.id = p.category_id
          WHERE p.is_published = 1 AND p.stock_qty > 0
          ORDER BY sort_rank, p.created_at DESC
          LIMIT 12'
    )->fetchAll();

    // ── Shop by category — curated six tiles (Pastrues/Locionist/Serum/Krem/Buzë/Sy) ──
    $catDefs = [
        ['label' => 'Pastrues',   'tag' => 'Cleanser',       'slug' => 'cleansers'],
        ['label' => 'Locionist',  'tag' => 'Lotion & Tonic', 'slug' => 'mists-tonics'],
        ['label' => 'Face Serum', 'tag' => 'Serum',          'slug' => 'serums-treatments'],
        ['label' => 'Face Cream', 'tag' => 'Cream',          'slug' => 'face-care'],
        ['label' => 'Lips',       'tag' => 'Buzë',           'slug' => null, 'like' => '%labbokiss%'],
        ['label' => 'Eye',        'tag' => 'Sy',             'slug' => 'eye-care'],
    ];

    // One query for all slug-based tiles (was one query per tile).
    $catSlugs = array_values(array_filter(array_column($catDefs, 'slug')));
    $in = implode(',', array_fill(0, count($catSlugs), '?'));
    $catStmt = db()->prepare(
        'SELECT c.slug, COUNT(p.id) AS n,
                (SELECT i.url FROM ' . tbl('products') . ' p2 JOIN ' . tbl('product_images') . ' i ON i.product_id = p2.id
                  WHERE p2.category_id = c.id ORDER BY i.is_primary DESC LIMIT 1) AS img
         FROM ' . tbl('categories') . " c
         LEFT JOIN " . tbl('products') . " p ON p.category_id = c.id AND p.is_published = 1
         WHERE c.slug IN ($in) GROUP BY c.id"
    );
    $catStmt->execute($catSlugs);
    $catRowsBySlug = [];
    foreach ($catStmt->fetchAll() as $row) { $catRowsBySlug[$row['slug']] = $row; }

    foreach ($catDefs as $def) {
        if ($def['slug']) {
            $row = $catRowsBySlug[$def['slug']] ?? ['n' => 0, 'img' => null];
        } else {
            // Virtual "Lips" tile — no dedicated category, match by slug/name instead.
            // Two plain queries (not one aggregate) to stay safe under ONLY_FULL_GROUP_BY.
            $cntStmt = db()->prepare(
                'SELECT COUNT(*) FROM ' . tbl('products') . ' WHERE is_published = 1 AND (slug LIKE ? OR name LIKE ?)'
            );
            $cntStmt->execute([$def['like'], '%Lip%']);
            $imgStmt = db()->prepare(
                'SELECT i.url FROM ' . tbl('products') . ' p JOIN ' . tbl('product_images') . ' i ON i.product_id = p.id
                 WHERE p.is_published = 1 AND (p.slug LIKE ? OR p.name LIKE ?) ORDER BY i.is_primary DESC LIMIT 1'
            );
            $imgStmt->execute([$def['like'], '%Lip%']);
            $row = ['n' => (int) $cntStmt->fetchColumn(), 'img' => $imgStmt->fetchColumn() ?: null];
        }
        $shopByCategory[] = $def + ['n' => (int) $row['n'], 'img' => $row['img']];
    }

    // Skin-concern tiles — real data from labbok_concerns (see database/labbok_concerns_seed.sql)
    // Only tile a concern that actually has something to show. Visibility is derived from
    // the data rather than a hand-managed is_active flag: hiding an empty concern by flag
    // meant it also vanished from the admin concerns picker, so it could never be given
    // products again — and a stale cached tile still linked to an empty result page.
    $concerns = db()->query(
        'SELECT c.name, c.slug, c.image FROM ' . tbl('concerns') . ' c
          WHERE c.is_active = 1
            AND EXISTS (SELECT 1 FROM ' . tbl('product_concerns') . ' pc
                          JOIN ' . tbl('products') . ' p ON p.id = pc.product_id
                         WHERE pc.concern_id = c.id AND p.is_published = 1)
          ORDER BY c.sort_order'
    )->fetchAll();

} catch (Throwable $e) {
    // Degrade gracefully for the visitor (likely cause: schema not imported yet),
    // but don't let a real production error (e.g. a lock timeout) go unlogged —
    // that would otherwise be indistinguishable from "database not ready".
    error_log('index.php homepage query failed: ' . $e->getMessage());
    $schemaOk = false;
}

// Store/pharmacy locations for the "Na gjeni" section — admin-managed (see admin/locations.php).
// Deliberately OUTSIDE the block above: labbok_locations arrives in a later migration
// (labbok_migration_2026_07b_locations.sql) than the rest of the schema, so a deployment
// that pulls this code before running it must lose only this section — not the whole
// homepage. Sharing the outer catch would swap the entire page for the "schema not ready"
// notice, which tells the operator to import files that would not fix it.
try {
    $locations = db()->query(
        'SELECT name, address, city, hours, phone, maps_url, photo, type
           FROM ' . tbl('locations') . '
          WHERE is_active = 1 ORDER BY sort_order, name'
    )->fetchAll();
} catch (Throwable $e) {
    error_log('index.php locations query failed (migration 2026_07b not run?): ' . $e->getMessage());
    $locations = [];
}

// The season still sets the hero eyebrow copy and the primary CTA target, even though
// the hero background is now the brand video rather than seasonal photography.
$sMeta      = season_meta();
$seasonKey  = current_season();
$seasonInfo = $sMeta[$seasonKey];

// Tell partials/header.php to render transparent over the hero — but only when
// there IS a hero. The !$schemaOk branch below renders a plain notice on a white
// page, where a transparent bar would be white-on-white and effectively invisible.
$heroHeader = $schemaOk;

$pageTitle = 'Ballina';
require __DIR__ . '/partials/header.php';
?>

<?php if (!$schemaOk): ?>
<section class="max-w-2xl mx-auto px-6 py-20">
  <div class="border border-line p-6 text-sm text-ink/70">
    Baza e të dhënave s'është gati. Importo <code>database/labbok_schema.sql</code> dhe
    <code>database/labbok_seed_catalog.sql</code> në phpMyAdmin, pastaj krijo adminin te
    <a class="text-ink underline" href="<?= url('/install.php') ?>">install.php</a>.
  </div>
</section>
<?php else: ?>

<!-- ══ 1) HERO — video background, side-aligned type ══ -->
<?php
// The hero background is the brand video at every width and in every season. The
// seasonal photography still drives the "Bli sipas stinës" tiles further down via
// season_hero(); only the hero stopped using it. The season still sets the eyebrow
// copy and the primary CTA's target below.
$heroVideo  = is_file(__DIR__ . '/assets/videos/hero.mp4') ? 'assets/videos/hero.mp4' : null;
$heroPoster = is_file(__DIR__ . '/assets/videos/hero-poster.jpg') ? 'assets/videos/hero-poster.jpg' : null;
?>
<section class="relative bg-ink overflow-hidden" style="height:92vh;min-height:620px;">
  <?php if ($heroVideo): ?>
    <?php /* Eager, native autoplay with a real <source> — the pattern that worked before the
             rebuild. No JS is required to START playback (the earlier data-src/.play() lazy
             swap was the fragile part), so the clip plays in any browser that allows muted
             autoplay, which is all of them. The poster paints instantly and is replaced by
             the first frame once it buffers. The pause button below is the accessibility
             accommodation (WCAG 2.2.2) in place of suppressing the video under reduce-motion. */ ?>
    <video id="heroVideo" class="absolute inset-0 w-full h-full object-cover"
           autoplay muted loop playsinline preload="auto"
           <?= $heroPoster ? 'poster="' . h(img_url($heroPoster)) . '"' : '' ?>
           aria-hidden="true">
      <source src="<?= h(img_url($heroVideo)) ?>" type="video/mp4">
    </video>
    <button type="button" id="heroMotionToggle" aria-pressed="false" aria-label="Ndalo videon"
            class="absolute bottom-6 right-6 z-20 inline-flex items-center justify-center w-10 h-10 rounded-full bg-black/35 text-white backdrop-blur-sm hover:bg-black/60 transition-colors">
      <svg data-icon="pause" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
      <svg data-icon="play" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4 hidden"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14Z"/></svg>
    </button>
  <?php elseif ($heroPoster): ?>
    <img src="<?= h(img_url($heroPoster)) ?>" alt=""
         class="absolute inset-0 w-full h-full object-cover">
  <?php endif; ?>

  <!-- Directional scrim: dark under the type, clear over the photography -->
  <?php /* The scrim is breakpoint-aware. A single horizontal gradient keyed to viewport width
           fails badly on phones: the copy spans almost the full width, well past the 75% stop
           where the gradient is already transparent, so white type landed at 1.30:1 over the
           light Verë and Dimër photography. Below md we use a full-width vertical scrim; from
           md up the directional treatment returns, with its stops pushed right and darkened. */ ?>
  <?php /* One bottom-weighted scrim at every width. The previous pair was breakpoint-aware and
           LEFT-weighted because the copy was left-aligned and vertically centred; now that the
           headline and link sit centred at the bottom, a left gradient protects empty frame and
           leaves the text over whatever the video happens to be doing. Measured against sampled
           video frames — see CLAUDE.md before touching these stops. */ ?>
  <div class="absolute inset-0"
       style="background:linear-gradient(180deg,rgba(0,0,0,.30) 0%,rgba(0,0,0,0) 28%,rgba(0,0,0,.28) 50%,rgba(0,0,0,.80) 100%);"></div>

  <?php /* padding-top clears the fixed 98px header but is kept small so the block stays close
           to the vertical centre — at the old 98px the tall copy block was pushed bottom-heavy
           and the CTAs collided with the scroll arrow. 32px balances "clear the header" against
           "stay centred". */ ?>
  <?php /* Centred and sitting low in the frame, per the reference layout: a single moderate
           headline over one plain underlined link — no eyebrow, no sub-copy, no pill buttons.
           padding-bottom is clamped rather than a bare vh so the block never collides with the
           scroll cue at the very bottom on short viewports. */ ?>
  <div class="relative h-full max-w-[1400px] mx-auto px-6 flex flex-col items-center justify-end text-center text-white"
       style="padding-bottom:clamp(58px,9vh,120px);">
    <h1 class="font-serif font-light text-[clamp(1.3rem,2vw,1.9rem)] leading-[1.2] mb-5">
      Vera është këtu
    </h1>
    <a href="<?= url('/shop.php?season=' . urlencode($seasonKey)) ?>"
       class="text-[13px] md:text-[14px] underline underline-offset-[6px] decoration-1 hover:opacity-70 transition-opacity">
      Koleksioni i <?= h($seasonInfo['gen'] ?? $seasonInfo['label']) ?>
    </a>
  </div>

  <div class="absolute bottom-7 left-1/2 -translate-x-1/2 text-white/70 animate-bounce">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.3" stroke="currentColor" class="w-5 h-5">
      <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7"/>
    </svg>
  </div>
</section>

<script>
  (function(){
    var v = document.getElementById('heroVideo');
    var btn = document.getElementById('heroMotionToggle');
    if (!v || !btn) return;
    var iconPause = btn.querySelector('[data-icon="pause"]');
    var iconPlay  = btn.querySelector('[data-icon="play"]');
    function reflect(paused){
      btn.setAttribute('aria-pressed', paused ? 'true' : 'false');
      btn.setAttribute('aria-label', paused ? 'Luaj videon' : 'Ndalo videon');
      if (iconPause) iconPause.classList.toggle('hidden', paused);
      if (iconPlay)  iconPlay.classList.toggle('hidden', !paused);
    }
    // The video autoplays for every visitor (native `autoplay` attribute) so it always moves;
    // the button is the pause/stop mechanism WCAG 2.2.2 requires for auto-starting motion.
    btn.addEventListener('click', function(){
      if (v.paused) { v.play(); } else { v.pause(); }
    });
    v.addEventListener('play',  function(){ reflect(false); });
    v.addEventListener('pause', function(){ reflect(true); });
    // A refused autoplay (rare for muted video) leaves the poster and the play icon showing.
    var p = v.play && v.play();
    if (p && p.catch) p.catch(function(){ reflect(true); });
  })();
</script>

<!-- ══ White utility strip — bounded by two rules: search (left) / store locator (right) ══ -->
<section class="bg-white border-t border-b border-line">
  <div class="max-w-[1400px] mx-auto px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-3 text-ink/70">
    <?php /* Lupa është buton submit, jo ikonë dekorative — klikimi mbi të kryen kërkimin
             njësoj si Enter, pa e detyruar përdoruesin ta gjejë tastin (rëndësishme në telefon). */ ?>
    <form action="<?= url('/shop.php') ?>" method="get" class="flex items-center gap-2 w-full sm:w-auto">
      <button type="submit" aria-label="Kërko" class="text-ink/70 hover:text-ink transition-colors shrink-0">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
          <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
        </svg>
      </button>
      <input type="text" name="q" placeholder="Kërko produkte…" class="flex-1 sm:w-64 text-[13px] border-0 focus:outline-none bg-transparent placeholder:text-ink/40">
    </form>
    <?php /* Lidhje direkte me pikën në Google Maps. target=_blank + rel=noopener që të
             hapet në tab të ri pa i dhënë faqes së jashtme akses te `window.opener`. */ ?>
    <a href="https://maps.app.goo.gl/fPUVjr5M348gDni49" target="_blank" rel="noopener noreferrer"
       class="flex items-center gap-2 text-[12px] uppercase tracking-[0.12em] hover:text-ink transition-colors whitespace-nowrap">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/>
      </svg>
      Gjej dyqanin më të afërt
    </a>
  </div>
</section>

<!-- ══ 2) FEATURED — infinite carousel, Online Exclusive bundle first ══ -->
<?php $items = $featured; require __DIR__ . '/partials/product_carousel.php'; ?>

<!-- ══ 3) SHOP BY SKIN CONCERN ══ -->
<section class="bg-sand py-20">
  <div class="max-w-[1400px] mx-auto px-6">
    <div class="flex items-end justify-between mb-12">
      <h2 class="text-[15px] md:text-[16px] uppercase tracking-[0.28em] font-medium text-ink">Bli sipas shqetësimit</h2>
      <a href="<?= url('/shop.php') ?>" class="text-[11px] uppercase tracking-[0.14em] text-ink/50 hover:text-ink border-b border-ink/30 pb-0.5 transition-colors">Shiko të gjitha</a>
    </div>
    <?php /* 3 kolona nga md-ja lart — me 6 shqetësime aktive dalin 3+3, pa vend bosh.
             max-w kufizon gjerësinë e rrjetit që të mos shtrihet krejt faqja. */ ?>
    <div class="grid grid-cols-2 md:grid-cols-3 gap-1.5 max-w-[1100px] mx-auto">
      <?php foreach ($concerns as $concern): ?>
        <a href="<?= url('/shop.php?concern=' . urlencode($concern['slug'])) ?>" class="group relative block overflow-hidden" style="aspect-ratio:1;">
          <img loading="lazy" decoding="async" src="<?= h(url('/' . ltrim($concern['image'], '/'))) ?>" alt="<?= h($concern['name']) ?>" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
          <div class="absolute inset-0 bg-ink/35 group-hover:bg-ink/50 transition-colors flex items-center justify-center text-center px-3">
            <span class="text-white text-[12px] md:text-[13px] font-semibold uppercase tracking-[0.12em]"><?= h($concern['name']) ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══ 4) SHOP BY CATEGORY — Pastrues / Locionist / Face Serum / Face Cream / Lips / Eye ══ -->
<?php if ($shopByCategory): ?>
<section class="max-w-[1400px] mx-auto px-6 py-20">
  <div class="border-t border-line pt-14 flex items-end justify-between mb-14">
    <h2 class="text-[15px] md:text-[16px] uppercase tracking-[0.28em] font-medium text-ink">Bli sipas kategorisë</h2>
    <a href="<?= url('/shop.php') ?>" class="text-[11px] uppercase tracking-[0.14em] text-ink/50 hover:text-ink border-b border-ink/30 pb-0.5 transition-colors">Shiko të gjitha</a>
  </div>
  <?php /* Të gjitha 6 kategoritë në një rresht të vetëm nga md-ja lart (6 kolona).
           Nën md kalojnë në 2 kolona që të mos dalin shumë të vogla në telefon.
           `object-cover` i mban fotot me të njëjtën madhësi vizuale. */ ?>
  <div class="grid grid-cols-2 md:grid-cols-6 gap-4">
    <?php foreach ($shopByCategory as $c):
      $href = $c['slug'] ? url('/shop.php?cat=' . urlencode($c['slug'])) : url('/shop.php?q=lip');
    ?>
      <a href="<?= $href ?>" class="group block">
        <div class="relative aspect-square bg-sand overflow-hidden mb-3">
          <?php if ($c['img']): ?>
            <img loading="lazy" decoding="async" src="<?= h(img_url($c['img'])) ?>" alt="<?= h($c['label']) ?>" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
          <?php endif; ?>
        </div>
        <p class="text-[12px] uppercase tracking-[0.14em] font-semibold text-ink text-center"><?= h($c['label']) ?></p>
        <p class="text-[10px] uppercase tracking-[0.1em] text-ink/40 text-center mt-0.5"><?= h($c['tag']) ?></p>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ══ 5) WHERE TO FIND US — real photos, admin-managed ══ -->
<?php if ($locations): $loc = $locations[0]; ?>
<?php
  // Full-bleed store image with the name + a single clickable link centred over it
  // (BR-residences style). "Shiko të gjitha" opens the dedicated store page
  // (location.php — Lake Aesthetic Clinic).
  $naAddr = trim($loc['address'] . ', ' . $loc['city'], ' ,');
?>
<section id="na-gjeni" class="relative overflow-hidden bg-clay" style="height:74vh;min-height:520px;">
  <?php if ($loc['photo']): ?>
    <img src="<?= h(img_url($loc['photo'])) ?>" alt="<?= h($loc['name']) ?>"
         class="absolute inset-0 w-full h-full object-cover">
  <?php endif; ?>
  <!-- Bottom-weighted scrim so the overlaid copy stays legible over the image. -->
  <div class="absolute inset-0" style="background:linear-gradient(to top,rgba(0,0,0,.62) 0%,rgba(0,0,0,.22) 42%,rgba(0,0,0,.12) 100%);"></div>

  <div class="relative h-full flex flex-col items-center justify-end text-center text-white px-6 pb-[12vh]">
    <p class="text-[11px] uppercase tracking-[0.3em] text-white/75 mb-4">Na gjeni</p>
    <h2 class="font-serif font-light text-[clamp(1.7rem,3.2vw,2.6rem)] leading-tight mb-2">
      <?= h($loc['name']) ?>
    </h2>
    <?php if ($naAddr): ?>
      <p class="text-white/80 text-[14px] mb-6"><?= h($naAddr) ?></p>
    <?php endif; ?>
    <a href="<?= url('/location.php') ?>"
       class="inline-block text-[13px] tracking-[0.06em] text-white border-b border-white/60 pb-1 hover:border-white transition-colors">
      Shiko të gjitha
    </a>
  </div>
</section>
<?php endif; ?>

<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php';
