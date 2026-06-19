<?php
require __DIR__ . '/app.php';

// Foundation landing: proves the DB + catalog seed work. The full storefront
// (home / shop / product / about / contact) is the next sub-project.
$products = [];
try {
    $products = db()->query(
        'SELECT p.name, p.slug, p.price, p.old_price, p.is_on_offer,
                (SELECT url FROM ' . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img
         FROM ' . tbl('products') . ' p
         WHERE p.is_published = 1
         ORDER BY p.created_at DESC LIMIT 8'
    )->fetchAll();
} catch (Throwable $e) {
    // schema not imported yet — show a hint below
}
$pageTitle = 'Home';
require __DIR__ . '/partials/header.php';
?>
<section class="max-w-6xl mx-auto px-5 py-16 text-center">
  <p class="text-goldink tracking-[0.3em] text-xs uppercase mb-3">Organic Cosmetics · Albania</p>
  <h1 class="font-serif text-5xl sm:text-6xl mb-4">LABBOK</h1>
  <p class="max-w-xl mx-auto text-ink/60">Premium botanical skincare. This is the new PHP + MySQL foundation — accounts, roles and audit are live.</p>
</section>

<?php if ($products): ?>
<section class="max-w-6xl mx-auto px-5 pb-16">
  <h2 class="font-serif text-2xl mb-6">From the catalogue</h2>
  <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
    <?php foreach ($products as $p): ?>
      <article class="bg-white rounded-2xl border border-line overflow-hidden">
        <div class="aspect-square bg-paper flex items-center justify-center">
          <?php if ($p['img']): ?>
            <img src="<?= h($p['img']) ?>" alt="<?= h($p['name']) ?>" class="w-full h-full object-cover">
          <?php endif; ?>
        </div>
        <div class="p-4">
          <h3 class="font-serif text-lg leading-tight"><?= h($p['name']) ?></h3>
          <p class="mt-1 text-sm">
            <span class="<?= $p['is_on_offer'] ? 'text-goldink font-medium' : '' ?>"><?= money($p['price']) ?></span>
            <?php if ($p['is_on_offer'] && $p['old_price']): ?>
              <span class="text-ink/40 line-through ml-1"><?= money($p['old_price']) ?></span>
            <?php endif; ?>
          </p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php else: ?>
<section class="max-w-2xl mx-auto px-5 pb-20">
  <div class="rounded-xl border border-line bg-white p-6 text-sm text-ink/70">
    <p class="font-medium text-ink mb-1">No catalogue data yet.</p>
    Import <code>database/labbok_schema.sql</code> then <code>database/labbok_seed_catalog.sql</code>
    in phpMyAdmin, and create your first admin at
    <a class="text-goldink underline" href="<?= url('/install.php') ?>">install.php</a>.
    See <code>README.md</code> for the full setup.
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php';
