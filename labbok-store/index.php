<?php
require __DIR__ . '/app.php';

$schemaOk = true;
$featured = $shopByCategory = $seasons = $essentials = $concerns = $locations = [];
$wish = wishlist_items();

// Seasonal collection metadata (labels/gradients/icons) — products are auto-selected
// from the matching categories via season_category_map() in includes/helpers.php.
$seasonGradients = [
    'pranvere' => 'linear-gradient(160deg,#7c8f6b,#3f4f38)',
    'vere'     => 'linear-gradient(160deg,#cf9a5c,#8a4f2a)',
    'vjeshte'  => 'linear-gradient(160deg,#9a6a3f,#5a3a20)',
    'dimer'    => 'linear-gradient(160deg,#7a8b9c,#33424f)',
];
$seasonIcons = [
    'flower' => '<svg viewBox="0 0 100 100" fill="none" stroke="#fff" stroke-width="2"><circle cx="50" cy="50" r="9"/><circle cx="50" cy="24" r="14"/><circle cx="50" cy="76" r="14"/><circle cx="24" cy="50" r="14"/><circle cx="76" cy="50" r="14"/></svg>',
    'sun'     => '<svg viewBox="0 0 100 100" fill="none" stroke="#fff" stroke-width="2"><circle cx="50" cy="50" r="18"/><g stroke-linecap="round"><path d="M50 8v14M50 78v14M8 50h14M78 50h14M20 20l10 10M70 70l10 10M80 20 70 30M30 70l-10 10"/></g></svg>',
    'leaf'    => '<svg viewBox="0 0 100 100" fill="none" stroke="#fff" stroke-width="2"><path d="M20 80C20 40 45 15 85 15 85 55 60 80 20 80Z"/><path d="M22 78 70 30"/></svg>',
    'snow'    => '<svg viewBox="0 0 100 100" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round"><path d="M50 8v84M15 27l70 46M85 27 15 73"/><path d="M50 22 40 15M50 22l10-7M50 78l-10 7M50 78l10 7M25 39l3-11M25 39l-11-3M75 39l-3-11M75 39l11-3M25 61l3 11M25 61l-11 3M75 61l-3 11M75 61l11 3"/></svg>',
];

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
                (SELECT url FROM ' . tbl('product_images') . ' i
                  WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img,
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

    // ── Seasonal collections — auto-selected from mapped categories ──
    // One query per season (was two: thumbnails + count) — a window function gets both.
    // Categories overlap between seasons (e.g. "mists-tonics" is in both Pranverë and
    // Verë), so this can't be batched further into a single cross-season query.
    foreach (season_category_map() as $key => $slugs) {
        $in = implode(',', array_fill(0, count($slugs), '?'));
        $stmt = db()->prepare(
            "SELECT id, name, img, total FROM (
                SELECT p.id, p.name,
                       (SELECT i.url FROM " . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY i.is_primary DESC LIMIT 1) AS img,
                       ROW_NUMBER() OVER (ORDER BY p.is_on_offer DESC, p.created_at DESC) AS rn,
                       COUNT(*) OVER () AS total
                FROM ' . tbl('products') . ' p
                LEFT JOIN ' . tbl('categories') . " c ON c.id = p.category_id
                WHERE p.is_published = 1 AND c.slug IN ($in)
             ) ranked WHERE rn <= 3"
        );
        $stmt->execute($slugs);
        $rows = $stmt->fetchAll();
        $count = $rows ? (int) $rows[0]['total'] : 0;
        $seasons[$key] = ['thumbs' => $rows, 'count' => $count];
    }

    // ── Essentials / seasonal offer bundle for the dark promo band ──
    $essentials = db()->query(
        "SELECT p.id, p.name, p.price, p.old_price, p.is_on_offer,
                (SELECT i.url FROM " . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY i.is_primary DESC LIMIT 1) AS img
         FROM ' . tbl('products') . " p
         WHERE p.is_published = 1 AND (p.slug LIKE '%essentials-set%' OR p.slug LIKE '%glow-set%')
         ORDER BY p.is_on_offer DESC LIMIT 1"
    )->fetch();
    if (!$essentials) {
        $essentials = db()->query(
            'SELECT p.id, p.name, p.price, p.old_price, p.is_on_offer,
                    (SELECT i.url FROM ' . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY i.is_primary DESC LIMIT 1) AS img
             FROM ' . tbl('products') . ' p WHERE p.is_published = 1 ORDER BY p.is_on_offer DESC, p.created_at DESC LIMIT 1'
        )->fetch();
    }

    // Skin-concern tiles — real data from labbok_concerns (see database/labbok_concerns_seed.sql)
    $concerns = db()->query(
        'SELECT name, slug, image FROM ' . tbl('concerns') . ' WHERE is_active = 1 ORDER BY sort_order'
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

$sMeta = season_meta();

$seasonKey  = current_season();
$seasonInfo = $sMeta[$seasonKey];
$heroMedia  = season_hero($seasonKey);

// Season tiles further down still want a photo per season; reuse the same resolver.
$seasonPhotos = [];
foreach (array_keys($sMeta) as $k) {
    $seasonPhotos[$k] = season_hero($k)['photo'];
}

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
  <div class="absolute inset-0 md:hidden" style="background:linear-gradient(180deg,rgba(0,0,0,.55) 0%,rgba(0,0,0,.48) 55%,rgba(0,0,0,.62) 100%);"></div>
  <div class="absolute inset-0 hidden md:block" style="background:linear-gradient(90deg,rgba(0,0,0,.62) 0%,rgba(0,0,0,.46) 50%,rgba(0,0,0,0) 82%);"></div>
  <div class="absolute inset-0" style="background:linear-gradient(180deg,rgba(0,0,0,.25) 0%,rgba(0,0,0,0) 30%,rgba(0,0,0,.35) 100%);"></div>

  <div class="relative h-full max-w-[1400px] mx-auto px-6 flex items-center" style="padding-top:98px;">
    <div class="max-w-xl text-white">
      <?php /* Full-opacity white, not white/75: at 11px over the scrim the translucent
               version measured 3.33:1, under the 4.5:1 AA floor for small text. */ ?>
      <p class="text-[11px] uppercase tracking-[0.3em] text-white mb-5">
        <?= h($seasonInfo['label']) ?> · <?= h($seasonInfo['tag']) ?>
      </p>
      <h1 class="font-serif font-light text-[clamp(2.6rem,6vw,5rem)] leading-[1.05] tracking-[-0.01em] mb-6">
        Lëkurë e pastër.<br><em class="italic">Natyrshëm e bukur.</em>
      </h1>
      <p class="text-white/95 text-[16px] md:text-[18px] max-w-md mb-10 font-light">
        Formula organike, punuar me dorë — rezultate që i sheh dhe i ndjen.
      </p>
      <div class="flex flex-wrap gap-3">
        <a href="<?= url('/shop.php?season=' . urlencode($seasonKey)) ?>"
           class="inline-block px-9 py-4 rounded-full bg-white text-ink text-[11px] uppercase tracking-[0.16em] font-semibold hover:bg-white/90 transition-colors">
          Koleksioni i <?= h($seasonInfo['label']) ?>
        </a>
        <a href="<?= url('/shop.php') ?>"
           class="inline-block px-9 py-4 rounded-full border border-white/70 text-white text-[11px] uppercase tracking-[0.16em] font-semibold hover:bg-white hover:text-ink transition-colors">
          Të gjitha produktet
        </a>
      </div>
    </div>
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
    <form action="<?= url('/shop.php') ?>" method="get" class="flex items-center gap-2 w-full sm:w-auto">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 shrink-0">
        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
      </svg>
      <input type="text" name="q" placeholder="Kërko produkte…" class="flex-1 sm:w-64 text-[13px] border-0 focus:outline-none bg-transparent placeholder:text-ink/40">
    </form>
    <?php /* Only offer the jump when there is something to jump to — the #na-gjeni section
             renders inside `if ($locations)`, so with no active locations this was a dead anchor. */ ?>
    <?php if ($locations): ?>
    <a href="#na-gjeni" class="flex items-center gap-2 text-[12px] uppercase tracking-[0.12em] hover:text-ink transition-colors whitespace-nowrap">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/>
      </svg>
      Gjej dyqanin më të afërt
    </a>
    <?php endif; ?>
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
    <div class="grid grid-cols-2 md:grid-cols-4 gap-1.5">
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
  <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-6">
    <?php foreach ($shopByCategory as $c):
      $href = $c['slug'] ? url('/shop.php?cat=' . urlencode($c['slug'])) : url('/shop.php?q=lip');
    ?>
      <a href="<?= $href ?>" class="group block">
        <div class="relative aspect-square bg-sand overflow-hidden mb-3">
          <?php if ($c['img']): ?>
            <img loading="lazy" decoding="async" src="<?= h(img_url($c['img'])) ?>" alt="<?= h($c['label']) ?>" class="w-full h-full object-contain p-6 transition-transform duration-500 group-hover:scale-105">
          <?php endif; ?>
        </div>
        <p class="text-[12px] uppercase tracking-[0.14em] font-semibold text-ink text-center"><?= h($c['label']) ?></p>
        <p class="text-[10px] uppercase tracking-[0.1em] text-ink/40 text-center mt-0.5"><?= h($c['tag']) ?></p>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ══ 5) SEASONAL COLLECTIONS ══ -->
<section class="bg-sand py-20">
  <div class="max-w-[1400px] mx-auto px-6">
    <p class="text-center text-[11px] uppercase tracking-[0.3em] text-ink/40 mb-3">Koleksionet</p>
    <h2 class="text-center font-serif font-light text-[clamp(1.8rem,3.5vw,2.6rem)] text-ink mb-14">Bli sipas stinës</h2>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
      <?php foreach ($sMeta as $key => $meta): $s = $seasons[$key] ?? ['thumbs' => [], 'count' => 0]; $photo = $seasonPhotos[$key] ?? null; ?>
        <a href="<?= url('/shop.php?season=' . urlencode($key)) ?>" class="group relative block overflow-hidden" style="aspect-ratio:3/4;<?= $photo ? 'background:#000;' : 'background:' . h($seasonGradients[$key]) . ';' ?>">
          <?php if ($photo): ?>
            <img loading="lazy" decoding="async" src="<?= h(img_url($photo)) ?>" alt="<?= h($meta['label']) ?>" class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
            <div class="absolute inset-0" style="background:linear-gradient(180deg,rgba(0,0,0,.12) 0%,rgba(0,0,0,.15) 40%,rgba(0,0,0,.6) 100%);"></div>
          <?php else: ?>
            <div class="absolute inset-0 flex items-center justify-center opacity-[0.16] group-hover:opacity-25 transition-opacity duration-500 scale-125">
              <div class="w-28 h-28"><?= $seasonIcons[$meta['icon']] ?></div>
            </div>
          <?php endif; ?>
          <div class="absolute inset-0 p-5 flex flex-col justify-between">
            <div>
              <p class="text-[10px] uppercase tracking-[0.2em] text-white/70 mb-1"><?= h($meta['tag']) ?></p>
              <h3 class="font-serif font-light text-[1.5rem] text-white leading-none"><?= h($meta['label']) ?></h3>
            </div>
            <div>
              <?php if ($s['thumbs']): ?>
                <div class="flex -space-x-3 mb-4">
                  <?php foreach ($s['thumbs'] as $t): ?>
                    <div class="w-10 h-10 rounded-full bg-white border-2 border-white overflow-hidden shadow">
                      <?php if ($t['img']): ?><img loading="lazy" decoding="async" src="<?= h(img_url($t['img'])) ?>" alt="<?= h($t['name']) ?>" class="w-full h-full object-contain p-1"><?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <span class="inline-flex items-center gap-1 text-white text-[10px] uppercase tracking-[0.14em] font-semibold border-b border-white/60 pb-0.5 group-hover:border-white transition-colors">
                <?= $s['count'] ?> produkte →
              </span>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══ 6) DARK "APP" PROMO BAND — seasonal offer, exclusive shipping, essentials set ══ -->
<section class="bg-clay py-20 overflow-hidden">
  <div class="max-w-[1400px] mx-auto px-6 grid md:grid-cols-2 gap-16 items-center">

    <!-- Phone-in-hand mockup (CSS-drawn — no stock photo needed) -->
    <div class="relative flex justify-center order-2 md:order-1">
      <div class="relative w-[250px] h-[520px] rounded-[2.4rem] border-[6px] border-white/15 bg-ink shadow-2xl overflow-hidden">
        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-24 h-5 bg-black/70 rounded-b-2xl z-10"></div>
        <?php if (!empty($essentials['img'])): ?>
          <img loading="lazy" decoding="async" src="<?= h(img_url($essentials['img'])) ?>" alt="<?= h($essentials['name'] ?? 'Essentials Set') ?>" class="w-full h-full object-cover opacity-95">
        <?php endif; ?>
        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/10 to-transparent"></div>
        <div class="absolute bottom-6 left-5 right-5 text-white">
          <p class="text-[9px] uppercase tracking-[0.2em] mb-1" style="color:#d8c39a">Online Exclusive</p>
          <p class="font-serif text-[1.05rem] leading-snug mb-3"><?= h($essentials['name'] ?? 'Essentials Set') ?></p>
          <?php if (!empty($essentials['id'])): ?>
            <a href="<?= url('/product.php?id=' . urlencode($essentials['id'])) ?>" class="inline-block px-4 py-2 rounded-full bg-white text-ink text-[9px] uppercase tracking-[0.14em] font-semibold">Shiko produktin</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Copy + offer badges -->
    <div class="text-white order-1 md:order-2">
      <p class="text-[11px] uppercase tracking-[0.3em] text-white/50 mb-4">Ofertë sezonale</p>
      <h2 class="font-serif font-light text-[clamp(1.9rem,3.5vw,2.8rem)] leading-snug mb-5">
        Transport ekskluziv<br>+ ofertë e veçantë
      </h2>
      <p class="text-white/70 text-[14px] max-w-md mb-8 leading-relaxed">
        Kushtet e stinës: transport ekskluziv, pako "Essentials Set" me ulje, dhe oferta që dalin vetëm online — për një kohë të kufizuar.
      </p>
      <div class="flex flex-wrap gap-3 mb-10">
        <span class="px-4 py-2 rounded-full border border-white/30 text-[11px] uppercase tracking-[0.12em]">Transport falas</span>
        <span class="px-4 py-2 rounded-full border border-white/30 text-[11px] uppercase tracking-[0.12em]">Ulje e veçantë</span>
        <span class="px-4 py-2 rounded-full border border-white/30 text-[11px] uppercase tracking-[0.12em]">Vetëm online</span>
      </div>
      <a href="<?= url('/shop.php') ?>" class="inline-block px-9 py-3.5 rounded-full bg-white text-ink text-[11px] uppercase tracking-[0.16em] font-semibold hover:bg-white/90 transition-colors">
        Shiko ofertën
      </a>
    </div>
  </div>

  <!-- Divider + "all new products" continuation -->
  <div class="max-w-[1400px] mx-auto px-6 mt-20 pt-14 border-t border-white/10 flex flex-wrap items-center justify-between gap-4">
    <h3 class="text-white text-[13px] uppercase tracking-[0.2em]">Të gjitha produktet e reja</h3>
    <a href="<?= url('/shop.php') ?>" class="text-white/70 hover:text-white text-[11px] uppercase tracking-[0.14em] border-b border-white/30 pb-0.5 transition-colors">Shiko të gjitha →</a>
  </div>
</section>

<!-- ══ 7) WHERE TO FIND US — real photos, admin-managed ══ -->
<?php if ($locations): $single = count($locations) === 1; ?>
<section id="na-gjeni" class="bg-white py-20">
  <div class="max-w-[1400px] mx-auto px-6">
    <p class="text-center text-[11px] uppercase tracking-[0.3em] text-ink/40 mb-3">Na gjeni</p>
    <h2 class="text-center font-serif font-light text-[clamp(1.8rem,3.5vw,2.6rem)] text-ink mb-14">
      Ku të na gjeni
    </h2>

    <?php if ($single): $loc = $locations[0]; ?>
      <!-- One location: large split panel -->
      <div class="grid md:grid-cols-[1.15fr,1fr] gap-10 lg:gap-16 items-center">
        <div class="relative overflow-hidden bg-mist" style="aspect-ratio:4/3;">
          <?php if ($loc['photo']): ?>
            <img loading="lazy" decoding="async" src="<?= h(img_url($loc['photo'])) ?>" alt="<?= h($loc['name']) ?>"
                 class="w-full h-full object-cover">
          <?php else: ?>
            <div class="absolute inset-0 flex items-center justify-center text-ink/25 font-serif text-2xl">LABBOK</div>
          <?php endif; ?>
        </div>
        <div>
          <?php if ($loc['type'] === 'pharmacy'): ?>
            <span class="inline-block mb-3 px-3 py-1 border border-line text-[10px] uppercase tracking-[0.14em] text-ink/50">Farmaci</span>
          <?php endif; ?>
          <h3 class="font-serif font-light text-[clamp(1.6rem,3vw,2.2rem)] text-ink mb-4"><?= h($loc['name']) ?></h3>
          <p class="text-[15px] text-ink/70 leading-relaxed mb-1">
            <?= h(trim($loc['address'] . ', ' . $loc['city'], ' ,')) ?>
          </p>
          <?php if ($loc['hours']): ?>
            <p class="text-[14px] text-ink/50 mb-1"><?= h($loc['hours']) ?></p>
          <?php endif; ?>
          <?php if ($loc['phone']): ?>
            <p class="text-[14px] text-ink/50 mb-6">
              <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $loc['phone'])) ?>" class="hover:text-ink transition-colors"><?= h($loc['phone']) ?></a>
            </p>
          <?php endif; ?>
          <div class="flex flex-wrap gap-3 mt-6">
            <?php if ($loc['maps_url']): ?>
              <a href="<?= h($loc['maps_url']) ?>" target="_blank" rel="noopener noreferrer"
                 class="inline-block px-8 py-3.5 rounded-full bg-ink text-white text-[11px] uppercase tracking-[0.14em] font-semibold hover:bg-goldink transition-colors">
                Shiko hartën
              </a>
            <?php endif; ?>
            <a href="<?= url('/shop.php') ?>"
               class="inline-block px-8 py-3.5 rounded-full border border-ink/70 text-ink text-[11px] uppercase tracking-[0.14em] font-semibold hover:bg-ink hover:text-white transition-colors">
              Blej online
            </a>
          </div>
        </div>
      </div>

    <?php else: ?>
      <!-- Two or more: card grid -->
      <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-8">
        <?php foreach ($locations as $loc): ?>
          <div class="group">
            <div class="relative overflow-hidden bg-mist mb-5" style="aspect-ratio:4/3;">
              <?php if ($loc['photo']): ?>
                <img loading="lazy" decoding="async" src="<?= h(img_url($loc['photo'])) ?>" alt="<?= h($loc['name']) ?>"
                     class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
              <?php else: ?>
                <div class="absolute inset-0 flex items-center justify-center text-ink/25 font-serif text-2xl">LABBOK</div>
              <?php endif; ?>
              <?php if ($loc['type'] === 'pharmacy'): ?>
                <span class="absolute top-3 left-3 bg-white/90 px-2 py-1 text-ink text-[9px] uppercase tracking-[0.14em] font-semibold">Farmaci</span>
              <?php endif; ?>
            </div>
            <h3 class="text-[15px] font-medium text-ink mb-1"><?= h($loc['name']) ?></h3>
            <p class="text-[13px] text-ink/60 leading-relaxed"><?= h(trim($loc['address'] . ', ' . $loc['city'], ' ,')) ?></p>
            <?php if ($loc['hours']): ?><p class="text-[12px] text-ink/40 mt-1"><?= h($loc['hours']) ?></p><?php endif; ?>
            <?php if ($loc['phone']): ?>
              <p class="text-[12px] text-ink/40 mt-0.5">
                <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $loc['phone'])) ?>" class="hover:text-ink transition-colors"><?= h($loc['phone']) ?></a>
              </p>
            <?php endif; ?>
            <?php if ($loc['maps_url']): ?>
              <a href="<?= h($loc['maps_url']) ?>" target="_blank" rel="noopener noreferrer"
                 class="inline-block mt-4 text-[11px] uppercase tracking-[0.14em] text-ink border-b border-ink/30 pb-0.5 hover:border-ink transition-colors">
                Shiko hartën
              </a>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <p class="text-center text-ink/45 text-[11px] uppercase tracking-[0.1em] mt-14">
      Na gjeni edhe online 24/7, ose në Instagram <?= h(INSTAGRAM_HANDLE) ?>
    </p>
  </div>
</section>
<?php endif; ?>

<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php';
