<?php
require __DIR__ . '/app.php';
$pageTitle = 'About us';
require __DIR__ . '/partials/header.php';
?>

<!-- Page hero -->
<section class="relative bg-ink text-white overflow-hidden" style="height:55vh;min-height:380px;">
  <video class="absolute inset-0 w-full h-full object-cover opacity-40" autoplay muted loop playsinline preload="auto" poster="<?= url('/assets/videos/hero-poster.jpg') ?>">
    <source src="<?= url('/assets/videos/la-maison.mp4') ?>" type="video/mp4">
  </video>
  <div class="absolute inset-0 bg-ink/60"></div>
  <div class="relative h-full flex flex-col items-center justify-center text-center px-6">
    <p class="text-[11px] tracking-[0.3em] uppercase text-white/60 mb-4">La Maison</p>
    <h1 class="font-serif font-light text-[clamp(2rem,5vw,3.5rem)] leading-snug">About LABBOK</h1>
  </div>
</section>

<!-- Main content -->
<div class="max-w-[900px] mx-auto px-6 py-20">

  <!-- Intro -->
  <div class="text-center mb-16">
    <p class="text-[11px] uppercase tracking-[0.15em] text-ink/40 mb-4">Our philosophy</p>
    <p class="font-sans font-light text-[1.5rem] text-ink leading-relaxed">
      Pure organic formulas, 100% visible results.
    </p>
  </div>

  <!-- Body text -->
  <div class="grid md:grid-cols-2 gap-12 mb-16">
    <div class="space-y-5 text-[15px] text-ink/75 leading-relaxed">
      <p>LABBOK creates premium organic cosmetics — clean, effective formulations made with naturally derived ingredients and a deep respect for the skin.</p>
      <p>Every product is <strong class="font-semibold text-ink">handmade</strong> and presented in <strong class="font-semibold text-ink">zero-waste wooden packaging</strong>. Our formulations are clinically inspired, cruelty-free, and built around an honest, results-led philosophy — gentle enough for sensitive skin, effective enough to see and feel.</p>
    </div>
    <div class="space-y-5 text-[15px] text-ink/75 leading-relaxed">
      <p>From triple-hyaluronic moisturisers and prebiotic mists to cold-pressed essential oils, each formula is chosen for what it does, not just how it looks.</p>
      <p>No parabens, no harsh sulphates, no synthetic dyes — only what your skin needs. LABBOK is committed to clean, transparent formulations you can trust.</p>
    </div>
  </div>

  <!-- Awards -->
  <div class="border-t border-line py-16">
    <p class="text-[11px] uppercase tracking-[0.15em] text-ink/40 text-center mb-10">Recognition</p>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-1">
      <?php foreach ([
        'Free From Skincare Awards 2024',
        'Pure Beauty Global Awards 2019',
        'European Enterprise Awards 2024',
        'Cruelty-Free · Animal Friendly',
      ] as $award): ?>
        <div class="bg-mist p-6 text-center text-[11px] uppercase tracking-[0.08em] text-ink/60 leading-snug"><?= h($award) ?></div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Free From section -->
  <div class="border-t border-line py-16">
    <div class="grid md:grid-cols-2 gap-10 items-center">
      <div>
        <p class="text-[11px] uppercase tracking-[0.15em] text-ink/40 mb-3">Our commitment</p>
        <h2 class="font-serif font-light text-[1.8rem] text-ink mb-5">100% Free From</h2>
        <p class="text-[15px] text-ink/70 leading-relaxed">No parabens, no harsh sulphates, no synthetic dyes — only what your skin needs. LABBOK is committed to clean, transparent formulations you can trust.</p>
      </div>
      <div class="grid grid-cols-2 gap-3 text-[12px] uppercase tracking-[0.08em] text-ink/60">
        <?php foreach (['Parabens','Harsh Sulphates','Synthetic Dyes','Mineral Oils','Silicones','Animal Ingredients'] as $f): ?>
          <div class="flex items-center gap-2 border border-line p-3">
            <span class="text-green-600 font-bold">✓</span><?= h($f) ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- CTA -->
  <div class="border-t border-line pt-14 text-center">
    <a href="<?= url('/shop.php') ?>" class="inline-block px-10 py-4 bg-ink text-white text-[12px] uppercase tracking-[0.12em] font-semibold hover:bg-ink/80 transition-colors">
      Explore the collection
    </a>
  </div>

  <p class="text-[11px] text-ink/35 mt-12 text-center">LABBOK is a brand of Apus Pharm Limited, Republic of Cyprus.</p>
</div>

<?php require __DIR__ . '/partials/footer.php';
