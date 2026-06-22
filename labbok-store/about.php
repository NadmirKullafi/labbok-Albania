<?php
require __DIR__ . '/app.php';
$pageTitle = 'About us';
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-3xl mx-auto px-5 py-14">
  <p class="text-goldink tracking-[0.3em] text-xs uppercase mb-3">Our story</p>
  <h1 class="font-serif text-5xl mb-6">About LABBOK</h1>
  <div class="space-y-5 text-ink/80 leading-relaxed">
    <p>LABBOK creates premium organic cosmetics rooted in botanical science — clean, effective formulations made with naturally derived ingredients and a deep respect for the skin.</p>
    <p>Each product is developed around a simple belief: that skincare should be honest, gentle, and beautifully made. From calendula creams to cold-pressed carrier oils, every formula is chosen for what it does, not just how it looks.</p>
    <p>We're proud to craft and share our rituals from Albania, bringing considered, plant-led care to everyday routines.</p>
  </div>
  <div class="mt-10">
    <a href="<?= url('/shop.php') ?>" class="px-6 py-3 rounded-full bg-ink text-paper hover:bg-goldink transition">Explore the collection</a>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php';
