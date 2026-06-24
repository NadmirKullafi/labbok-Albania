<?php
require __DIR__ . '/app.php';

$schemaOk = true;
$icons = $categories = [];
try {
    // "Our Icons" — featured products (prefer on-offer, then newest), with image
    $icons = db()->query(
        'SELECT p.id, p.name, p.price, p.old_price, p.is_on_offer,
                (SELECT url FROM ' . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img
         FROM ' . tbl('products') . ' p
         WHERE p.is_published = 1
         ORDER BY p.is_on_offer DESC, p.created_at DESC LIMIT 4'
    )->fetchAll();
    $categories = db()->query(
        'SELECT c.name, c.slug,
                (SELECT i.url FROM ' . tbl('products') . ' p JOIN ' . tbl('product_images') . ' i ON i.product_id = p.id
                  WHERE p.category_id = c.id ORDER BY i.is_primary DESC LIMIT 1) AS img
         FROM ' . tbl('categories') . ' c WHERE c.is_active = 1 ORDER BY c.sort_order, c.name LIMIT 8'
    )->fetchAll();
} catch (Throwable $e) { $schemaOk = false; }

$concerns = [
  ['Hydration', 'assets/products/labbok-day-cream-hydration-and-glow-50ml-1.jpg'],
  ['Anti-Ageing', 'assets/products/labbok-advance-antiaging-day-cream-50ml-1.jpg'],
  ['Radiance', 'assets/products/labbok-serum-all-vitamins-with-prebiotics-30ml-1.png'],
  ['Soothing', 'assets/products/labbok-restorative-calendula-face-and-body-cream-100ml-1.jpg'],
  ['Purifying', 'assets/products/labbok-cleansing-foam-with-anti-pollution-filters-150-ml-1.jpg'],
  ['Firmness', 'assets/products/labbok-triple-hyaluronic-acid-serum-15ml-1.jpg'],
  ['Sensitive Skin', 'assets/products/labbok-24h-il-free-moisturizing-cream-50ml-1.png'],
  ['Even Tone', 'assets/products/labbok-eventone-peptides-lightening-serum-1.webp'],
];

$pageTitle = 'Home';
require __DIR__ . '/partials/header.php';
?>
<?php if (!$schemaOk): ?>
<section class="max-w-2xl mx-auto px-5 py-20">
  <div class="rounded-xl border border-line bg-mist p-6 text-sm text-ink/70">
    Database not set up yet. Import <code>database/labbok_schema.sql</code> and
    <code>database/labbok_seed_catalog.sql</code> in phpMyAdmin, then create your admin at
    <a class="text-goldink underline" href="<?= url('/install.php') ?>">install.php</a>.
  </div>
</section>
<?php else: ?>

<!-- Hero -->
<section class="relative bg-ink text-white overflow-hidden">
  <video class="absolute inset-0 w-full h-full object-cover opacity-60" autoplay muted loop playsinline preload="auto" poster="<?= url('/assets/videos/hero-poster.jpg') ?>">
    <source src="<?= url('/assets/videos/hero.mp4') ?>" type="video/mp4">
  </video>
  <div class="absolute inset-0 bg-ink/50"></div>
  <div class="relative max-w-6xl mx-auto px-5 py-28 md:py-44 text-center">
    <p class="tracking-[0.35em] text-xs uppercase text-white/70 mb-5">Organic Cosmetics · Cyprus</p>
    <h1 class="font-serif text-4xl md:text-6xl font-light leading-tight mb-6 drop-shadow">Pure Organic Formulas<br>100% Visible Results</h1>
    <p class="max-w-xl mx-auto text-white/80 mb-9">Award-winning, handmade skincare — clinically inspired and naturally formulated, in zero-waste packaging.</p>
    <a href="<?= url('/shop.php') ?>" class="inline-block px-8 py-3 border border-white/80 hover:bg-white hover:text-ink transition text-sm uppercase tracking-wider">Shop now</a>
  </div>
</section>

<!-- Our Icons -->
<?php if ($icons): ?>
<section class="max-w-6xl mx-auto px-5 py-16">
  <div class="text-center mb-10">
    <h2 class="font-serif text-3xl font-light">Our Icons</h2>
    <p class="text-ink/50 text-sm mt-2">The formulations our community returns to</p>
  </div>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
    <?php foreach ($icons as $p): ?>
      <article class="group text-center">
        <a href="<?= url('/product.php?id=' . urlencode($p['id'])) ?>" class="block aspect-[4/5] bg-mist overflow-hidden">
          <?php if ($p['img']): ?><img src="<?= h(img_url($p['img'])) ?>" alt="<?= h($p['name']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-500"><?php endif; ?>
        </a>
        <h3 class="font-serif text-lg mt-4"><a href="<?= url('/product.php?id=' . urlencode($p['id'])) ?>" class="hover:text-goldink"><?= h($p['name']) ?></a></h3>
        <p class="text-sm mt-1">
          <span class="<?= $p['is_on_offer'] ? 'text-goldink' : 'text-ink/70' ?>"><?= money($p['price']) ?></span>
          <?php if ($p['is_on_offer'] && $p['old_price']): ?><span class="text-ink/40 line-through ml-1"><?= money($p['old_price']) ?></span><?php endif; ?>
        </p>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- By Concern -->
<section class="bg-mist">
  <div class="max-w-6xl mx-auto px-5 py-16">
    <div class="text-center mb-10">
      <h2 class="font-serif text-3xl font-light">By Concern</h2>
      <p class="text-ink/50 text-sm mt-2">Find a ritual for your skin's priority</p>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
      <?php foreach ($concerns as [$cName, $cImg]): ?>
        <a href="<?= url('/shop.php') ?>" class="group relative block aspect-[4/3] overflow-hidden bg-mist">
          <img src="<?= h(img_url($cImg)) ?>" alt="<?= h($cName) ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
          <span class="absolute inset-0 bg-ink/35 group-hover:bg-ink/45 transition flex items-center justify-center">
            <span class="text-white font-serif text-xl tracking-wide"><?= h($cName) ?></span>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Shop by Category -->
<?php if ($categories): ?>
<section class="max-w-6xl mx-auto px-5 py-16">
  <div class="text-center mb-10">
    <h2 class="font-serif text-3xl font-light">Shop by Category</h2>
  </div>
  <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
    <?php foreach ($categories as $c): ?>
      <a href="<?= url('/shop.php?cat=' . urlencode($c['slug'])) ?>" class="group relative block aspect-square bg-mist overflow-hidden">
        <?php if ($c['img']): ?><img src="<?= h(img_url($c['img'])) ?>" alt="<?= h($c['name']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-500"><?php endif; ?>
        <span class="absolute inset-0 bg-ink/30 group-hover:bg-ink/40 transition flex items-center justify-center">
          <span class="text-white font-serif text-xl uppercase tracking-wider text-center px-2"><?= h($c['name']) ?></span>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- La Maison (brand film as background) -->
<section class="relative bg-ink text-white overflow-hidden">
  <video class="absolute inset-0 w-full h-full object-cover opacity-55" autoplay muted loop playsinline preload="auto" poster="<?= url('/assets/videos/hero-poster.jpg') ?>">
    <source src="<?= url('/assets/videos/la-maison.mp4') ?>" type="video/mp4">
  </video>
  <div class="absolute inset-0 bg-ink/60"></div>
  <div class="relative max-w-4xl mx-auto px-5 py-28 md:py-40 text-center">
    <p class="tracking-[0.35em] text-xs uppercase text-white/70 mb-4">La Maison</p>
    <h2 class="font-serif text-3xl md:text-4xl font-light mb-5 drop-shadow">Award-winning, naturally formulated</h2>
    <p class="text-white/80 max-w-2xl mx-auto mb-6">Handmade in Cyprus with naturally derived actives and zero-waste wooden packaging — clean, effective and cruelty-free.</p>
    <p class="text-white/60 text-xs uppercase tracking-wider max-w-2xl mx-auto mb-8">Free From Skincare Awards 2024 · Pure Beauty Global Awards 2019 · European Enterprise Awards 2024 · Cruelty-Free</p>
    <a href="<?= url('/about.php') ?>" class="inline-block px-8 py-3 border border-white/80 hover:bg-white hover:text-ink transition text-sm uppercase tracking-wider">Our story</a>
  </div>
</section>

<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php';
