<?php
require __DIR__ . '/app.php';

/**
 * Physical-store page — Lake Aesthetic Clinic, LABBOK's stockist in Tiranë.
 * Reached from the homepage "Ku të na gjeni" section ("Shiko të gjitha").
 * The hero photo comes from the primary labbok_locations row when available,
 * falling back to the seeded store photo; the rich details below are the
 * clinic's own Google Business information.
 */
$photo = 'assets/stock/na-gjeni.jpg';
try {
    $p = db()->query(
        'SELECT photo FROM ' . tbl('locations') . ' WHERE is_active = 1 ORDER BY sort_order, name LIMIT 1'
    )->fetchColumn();
    if ($p) { $photo = $p; }
} catch (Throwable $e) {
    // locations table not migrated — the fallback photo is fine.
}

$clinic = [
    'name'         => 'Lake Aesthetic Clinic',
    'rating'       => 5.0,
    'reviews'      => 13,
    'type'         => 'Klinikë estetike',
    'address'      => 'Liqeni i Thatë, Rruga Hamdi Garunja, Tiranë 1001',
    'located_in'   => 'Radisson Collection Morina Hotel, Tiranë',
    'hours'        => 'Hapur · mbyllet në 20:00',
    'phone'        => '+355 69 781 6767',
    'website'      => 'https://beautybooking.al',
    'website_label'=> 'beautybooking.al',
    'plus_code'    => '8R39+R5 Tiranë',
    'women_owned'  => true,
    // Canonical Google Maps place URL (place ID + coordinates); the ?entry/&g_ep
    // tracking tail from the shared link is dropped — it is session-specific.
    'maps_url'     => 'https://www.google.com/maps/place/Lake+Aesthetic+Clinic/@41.3045777,19.8153758,623m/data=!3m1!1e3!4m6!3m5!1s0x1350310011cdd799:0xbd3d2eece9c31308!8m2!3d41.3045737!4d19.8179507!16s%2Fg%2F11w9sw3d0m',
];

// The clinic's Google reviews, rendered in Albanian to match the site.
$reviewsList = [
    [
        'name'  => 'Vera Sinani',
        'meta'  => '5 vlerësime',
        'when'  => 'një vit më parë',
        'stars' => 5,
        'text'  => 'Doja të falënderoja zonjat e klinikës për rekomandimin dhe udhëzimet se si t\'i përdor kremrat për rutinën time të përditshme. I kam përdorur vetëm prej 10 ditësh — ndjej një ndryshim në prekje, një ndjesi lehtësie, dhe lëkura ime është bërë më e ndritshme. Faleminderit për shërbimin dhe cilësinë. 🥰',
    ],
    [
        'name'  => 'Uendi Hysa',
        'meta'  => 'Local Guide · 7 vlerësime',
        'when'  => '3 muaj më parë',
        'stars' => 5,
        'text'  => 'Pata një përvojë të mrekullueshme në Lake Aesthetic Center! Që nga momenti që hyra, u ndjeva e mirëpritur dhe e kujdesur. Stafi është tepër i sjellshëm, profesional dhe shumë i vëmendshëm ndaj çdo detaji, duke u siguruar që të ndihesh rehat.',
    ],
    [
        'name'  => 'Genta Hajdaraj',
        'meta'  => '3 vlerësime',
        'when'  => '9 muaj më parë',
        'stars' => 5,
        'text'  => 'Pata një përvojë të mrekullueshme në këtë klinikë! Stafi është shumë mikpritës dhe i vëmendshëm. Vendi është i pastër, relaksues dhe shërbimi është i shkëlqyer. Rekomandohet shumë!',
    ],
];

/** Render a 5-star rating (filled up to $n). */
$stars = function (int $n, string $size = 'text-[15px]') {
    $out = '';
    for ($i = 1; $i <= 5; $i++) {
        $out .= '<span class="' . $size . ' ' . ($i <= $n ? 'text-gold' : 'text-line') . '">★</span>';
    }
    return $out;
};

$heroHeader = true;
$pageTitle = $clinic['name'];
$pageDescription = $clinic['name'] . ' — ' . $clinic['address'] . '. Ku të na gjeni: dyqani fizik i LABBOK në Tiranë, brenda ' . $clinic['located_in'] . '.';
require __DIR__ . '/partials/header.php';
?>

<!-- ══ HERO — full-bleed store photo with the clinic name ══ -->
<section class="relative overflow-hidden bg-clay" style="height:72vh;min-height:500px;">
  <img src="<?= h(img_url($photo)) ?>" alt="<?= h($clinic['name']) ?>" class="absolute inset-0 w-full h-full object-cover">
  <div class="absolute inset-0" style="background:linear-gradient(to top,rgba(0,0,0,.66) 0%,rgba(0,0,0,.25) 45%,rgba(0,0,0,.15) 100%);"></div>

  <div class="relative h-full flex flex-col items-center justify-end text-center text-white px-6 pb-[12vh]" style="padding-top:98px;">
    <p class="text-[11px] uppercase tracking-[0.3em] text-white/75 mb-4">Na gjeni</p>
    <h1 class="font-serif font-light text-[clamp(1.9rem,4vw,3.2rem)] leading-tight mb-3"><?= h($clinic['name']) ?></h1>
    <div class="flex items-center justify-center gap-2 text-white/90">
      <span class="font-medium text-[15px]"><?= number_format($clinic['rating'], 1) ?></span>
      <span class="leading-none"><?= $stars((int) round($clinic['rating'])) ?></span>
      <span class="text-white/70 text-[13px]"><?= (int) $clinic['reviews'] ?> vlerësime</span>
    </div>
    <p class="text-white/70 text-[13px] mt-3"><?= h($clinic['located_in']) ?></p>
  </div>
</section>

<!-- ══ DETAILS + ACTIONS ══ -->
<section class="bg-white py-16 md:py-20">
  <div class="max-w-[1100px] mx-auto px-6 grid md:grid-cols-[1.1fr,1fr] gap-12 lg:gap-20">

    <!-- Details -->
    <div>
      <p class="text-[11px] uppercase tracking-[0.3em] text-ink/40 mb-3">Informacion</p>
      <h2 class="font-serif font-light text-[clamp(1.5rem,3vw,2.1rem)] text-ink mb-8">Dyqani ynë fizik</h2>

      <dl class="space-y-5 text-[15px]">
        <div class="flex gap-4">
          <dt class="w-28 shrink-0 text-ink/40 text-[13px] uppercase tracking-[0.1em] pt-0.5">Adresa</dt>
          <dd class="text-ink/80 leading-relaxed"><?= h($clinic['address']) ?><br><span class="text-ink/50">Brenda <?= h($clinic['located_in']) ?></span></dd>
        </div>
        <div class="flex gap-4">
          <dt class="w-28 shrink-0 text-ink/40 text-[13px] uppercase tracking-[0.1em] pt-0.5">Orari</dt>
          <dd class="text-ink/80"><span class="text-goldink font-medium">Hapur</span> · mbyllet në 20:00</dd>
        </div>
        <div class="flex gap-4">
          <dt class="w-28 shrink-0 text-ink/40 text-[13px] uppercase tracking-[0.1em] pt-0.5">Telefon</dt>
          <dd><a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $clinic['phone'])) ?>" class="text-ink/80 hover:text-ink border-b border-ink/20 hover:border-ink transition-colors"><?= h($clinic['phone']) ?></a></dd>
        </div>
        <div class="flex gap-4">
          <dt class="w-28 shrink-0 text-ink/40 text-[13px] uppercase tracking-[0.1em] pt-0.5">Rezervime</dt>
          <dd><a href="<?= h($clinic['website']) ?>" target="_blank" rel="noopener noreferrer" class="text-ink/80 hover:text-ink border-b border-ink/20 hover:border-ink transition-colors"><?= h($clinic['website_label']) ?></a></dd>
        </div>
        <div class="flex gap-4">
          <dt class="w-28 shrink-0 text-ink/40 text-[13px] uppercase tracking-[0.1em] pt-0.5">Plus code</dt>
          <dd class="text-ink/80 font-mono text-[13px]"><?= h($clinic['plus_code']) ?></dd>
        </div>
      </dl>

      <?php if ($clinic['women_owned']): ?>
        <span class="inline-flex items-center gap-2 mt-8 px-3 py-1.5 border border-line rounded-full text-[11px] uppercase tracking-[0.12em] text-ink/60">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-3.5 h-3.5"><circle cx="12" cy="8" r="5"/><path stroke-linecap="round" d="M12 13v8M9 18h6"/></svg>
          Biznes i drejtuar nga gra
        </span>
      <?php endif; ?>
    </div>

    <!-- Actions -->
    <div class="md:pt-14">
      <div class="border border-line rounded-2xl p-7 space-y-3">
        <a href="<?= h($clinic['maps_url']) ?>" target="_blank" rel="noopener noreferrer"
           class="flex items-center justify-center gap-2 w-full py-3.5 rounded-full bg-ink text-white text-[12px] uppercase tracking-[0.14em] font-semibold hover:bg-goldink transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
          Merr drejtimet
        </a>
        <a href="<?= h($clinic['website']) ?>" target="_blank" rel="noopener noreferrer"
           class="flex items-center justify-center gap-2 w-full py-3.5 rounded-full border border-ink/70 text-ink text-[12px] uppercase tracking-[0.14em] font-semibold hover:bg-ink hover:text-white transition-colors">
          Rezervo një takim
        </a>
        <a href="<?= url('/shop.php') ?>"
           class="flex items-center justify-center gap-2 w-full py-3.5 rounded-full text-ink/60 text-[12px] uppercase tracking-[0.14em] font-medium hover:text-ink transition-colors">
          Blej online
        </a>
      </div>
    </div>
  </div>
</section>

<!-- ══ REVIEWS ══ -->
<section class="bg-sand py-16 md:py-20">
  <div class="max-w-[1100px] mx-auto px-6">
    <div class="text-center mb-12">
      <p class="text-[11px] uppercase tracking-[0.3em] text-ink/40 mb-3">Vlerësime</p>
      <div class="flex items-center justify-center gap-3">
        <span class="font-serif font-light text-[3rem] leading-none text-ink"><?= number_format($clinic['rating'], 1) ?></span>
        <div class="text-left">
          <div class="leading-none"><?= $stars((int) round($clinic['rating'])) ?></div>
          <p class="text-[13px] text-ink/50 mt-1"><?= (int) $clinic['reviews'] ?> vlerësime në Google</p>
        </div>
      </div>
    </div>

    <div class="grid md:grid-cols-3 gap-6">
      <?php foreach ($reviewsList as $r): ?>
        <figure class="bg-white border border-line rounded-2xl p-6 flex flex-col">
          <div class="leading-none mb-3"><?= $stars((int) $r['stars'], 'text-[13px]') ?></div>
          <blockquote class="text-[14px] text-ink/75 leading-relaxed flex-1"><?= h($r['text']) ?></blockquote>
          <figcaption class="mt-5 pt-4 border-t border-line">
            <p class="text-[13px] font-medium text-ink"><?= h($r['name']) ?></p>
            <p class="text-[11px] text-ink/40 mt-0.5"><?= h($r['meta']) ?> · <?= h($r['when']) ?></p>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>

    <p class="text-center mt-10">
      <a href="<?= h($clinic['maps_url']) ?>" target="_blank" rel="noopener noreferrer"
         class="inline-block text-[12px] uppercase tracking-[0.14em] text-ink border-b border-ink/30 pb-1 hover:border-ink transition-colors">
        Lexo të gjitha vlerësimet në Google
      </a>
    </p>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php';
