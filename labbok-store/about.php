<?php
require __DIR__ . '/app.php';
$pageTitle = 'About us';
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-3xl mx-auto px-5 py-14">
  <p class="text-goldink tracking-[0.3em] text-xs uppercase mb-3">La Maison</p>
  <h1 class="font-serif text-5xl mb-6">About LABBOK</h1>
  <div class="space-y-5 text-ink/80 leading-relaxed">
    <p><strong>Pure organic formulas, 100% visible results.</strong> LABBOK creates premium organic cosmetics — clean, effective formulations made with naturally derived ingredients and a deep respect for the skin.</p>
    <p>Every product is <strong>handmade</strong> and presented in <strong>zero-waste wooden packaging</strong>. Our formulations are clinically inspired, cruelty-free, and built around an honest, results-led philosophy — gentle enough for sensitive skin, effective enough to see and feel.</p>
    <p>From triple-hyaluronic moisturisers and prebiotic mists to cold-pressed essential oils, each formula is chosen for what it does, not just how it looks.</p>
  </div>

  <div class="grid grid-cols-2 md:grid-cols-4 gap-3 my-10">
    <?php foreach ([
      'Free From Skincare Awards 2024',
      'Pure Beauty Global Awards 2019',
      'European Enterprise Awards 2024',
      'Cruelty-Free · Animal Friendly',
    ] as $award): ?>
      <div class="bg-mist border border-line p-4 text-center text-xs uppercase tracking-wider text-ink/70"><?= h($award) ?></div>
    <?php endforeach; ?>
  </div>

  <div class="space-y-5 text-ink/80 leading-relaxed">
    <h2 class="font-serif text-2xl">100% Free From</h2>
    <p>No parabens, no harsh sulphates, no synthetic dyes — only what your skin needs. LABBOK is committed to clean, transparent formulations you can trust.</p>
  </div>

  <div class="mt-10">
    <a href="<?= url('/shop.php') ?>" class="px-6 py-3 rounded-full bg-ink text-paper hover:bg-goldink transition">Explore the collection</a>
  </div>

  <p class="text-xs text-ink/40 mt-12 border-t border-line pt-5">LABBOK is a brand of Apus Pharm Limited, Republic of Cyprus.</p>
</div>
<?php require __DIR__ . '/partials/footer.php';
