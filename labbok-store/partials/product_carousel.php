<?php
/**
 * Infinite featured-product carousel. Expects in scope:
 *   $items — product rows (id, name, price, old_price, is_on_offer, stock_qty,
 *            img, and optionally category_name / is_new / is_exclusive / is_bundle)
 *   $wish  — array of wishlisted product ids (optional)
 *
 * The track renders $items twice; the second pass is `inert` so the duplicate
 * cards are invisible to screen readers and unreachable by keyboard. Under five
 * items a loop reads as a glitch rather than a design, so it degrades to a grid.
 */
$wish  = $wish ?? [];
$items = array_values($items ?? []);
if (!$items) return;
$loop = count($items) >= 5;
?>
<section class="bg-white py-20">
  <div class="max-w-[1400px] mx-auto px-6">
    <p class="text-center text-[11px] uppercase tracking-[0.3em] text-ink/40 mb-3">Të përzgjedhura</p>
    <h2 class="text-center font-serif font-light text-[clamp(1.8rem,3.5vw,2.6rem)] text-ink mb-12">Produktet tona</h2>

    <?php if (!$loop): ?>
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-10 max-w-4xl mx-auto">
        <?php foreach ($items as $p) require __DIR__ . '/product_card.php'; ?>
      </div>
    <?php else: ?>
      <div class="relative" id="featuredCarousel">
        <ul id="featuredTrack" class="flex gap-6 overflow-x-auto">
          <?php for ($pass = 0; $pass < 2; $pass++): ?>
            <?php foreach ($items as $p): ?>
              <li class="shrink-0 w-[78%] sm:w-[46%] lg:w-[23%]" style="scroll-snap-align:start;"
                  <?= $pass ? 'inert aria-hidden="true"' : '' ?>>
                <?php require __DIR__ . '/product_card.php'; ?>
              </li>
            <?php endforeach; ?>
          <?php endfor; ?>
        </ul>

        <button type="button" data-carousel="prev" aria-label="Produkti i mëparshëm"
                class="hidden md:flex absolute left-0 top-[38%] -translate-x-1/2 items-center justify-center w-11 h-11 rounded-full bg-white/90 text-ink shadow-md hover:bg-white transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
        </button>
        <button type="button" data-carousel="next" aria-label="Produkti tjetër"
                class="hidden md:flex absolute right-0 top-[38%] translate-x-1/2 items-center justify-center w-11 h-11 rounded-full bg-white/90 text-ink shadow-md hover:bg-white transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
        </button>

      <?php /* WCAG 2.2.2 (Level A): motion that starts automatically and runs beyond five
               seconds needs a persistent, discoverable way to stop it. Hover/focus pausing is
               transient and does not satisfy that, so this toggle is visible at every
               breakpoint — unlike the arrows, which are md-and-up only. */ ?>
      <div class="flex justify-center mt-8">
        <button type="button" data-carousel="toggle" aria-pressed="false"
                aria-controls="featuredTrack"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-ink/25 text-[10px] uppercase tracking-[0.14em] text-ink/60 hover:text-ink hover:border-ink/60 transition-colors">
          <svg data-carousel="icon-pause" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-3 h-3"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
          <svg data-carousel="icon-play" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-3 h-3 hidden"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14Z"/></svg>
          <span data-carousel="toggle-label">Ndalo rrëshqitjen</span>
        </button>
      </div>
      </div>
    <?php endif; ?>

    <div class="text-center mt-14">
      <a href="<?= url('/shop.php') ?>"
         class="inline-block px-9 py-3 border border-ink/70 text-[11px] uppercase tracking-[0.18em] font-medium text-ink hover:bg-ink hover:text-white transition-colors rounded-full">
        Shiko të gjitha
      </a>
    </div>
  </div>
</section>

<?php if ($loop): ?>
<script>
  (function(){
    var wrap = document.getElementById('featuredCarousel');
    if (!wrap) return;
    var track = document.getElementById('featuredTrack');
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var paused = false;

    function half(){ return track.scrollWidth / 2; }
    function cardWidth(){
      var first = track.querySelector('li');
      return first ? first.getBoundingClientRect().width + 24 : 320; // 24 = gap-6
    }
    // Only ever wrap forwards: scrollLeft is 0 on load, so a backwards wrap here
    // would teleport the track before the visitor has touched it.
    function wrapForward(){
      var h = half();
      if (h > 0 && track.scrollLeft >= h) track.scrollLeft -= h;
    }
    function step(){
      if (!paused) { track.scrollLeft += 0.5; wrapForward(); }
      window.requestAnimationFrame(step);
    }

    track.addEventListener('scroll', wrapForward, { passive: true });

    var next = wrap.querySelector('[data-carousel="next"]');
    var prev = wrap.querySelector('[data-carousel="prev"]');
    if (next) next.addEventListener('click', function(){
      track.scrollBy({ left: cardWidth(), behavior: 'smooth' });
    });
    if (prev) prev.addEventListener('click', function(){
      // Jump a full set forward first so there is always room to scroll back into.
      if (track.scrollLeft < cardWidth()) track.scrollLeft += half();
      track.scrollBy({ left: -cardWidth(), behavior: 'smooth' });
    });

    // Scroll-snapping and autoplay cannot both own scrollLeft: snapping drags the loop's
    // sub-pixel steps back to the current snap point. So snapping is enabled only while
    // autoplay is paused — i.e. exactly when a person is driving the scroll.
    // `paused` is transient (hover/focus/touch). `userPaused` is sticky: once someone presses
    // the stop button, no hover-out may restart the motion for them.
    var userPaused = false;
    function pause(){ paused = true;  track.classList.add('is-snapping'); }
    function resume(){
      if (userPaused) return;
      paused = false;
      track.classList.remove('is-snapping');
    }

    var toggleBtn = wrap.querySelector('[data-carousel="toggle"]');
    if (toggleBtn) {
      var iconPause = toggleBtn.querySelector('[data-carousel="icon-pause"]');
      var iconPlay  = toggleBtn.querySelector('[data-carousel="icon-play"]');
      var lbl       = toggleBtn.querySelector('[data-carousel="toggle-label"]');
      toggleBtn.addEventListener('click', function(){
        userPaused = !userPaused;
        toggleBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
        if (lbl) lbl.textContent = userPaused ? 'Vazhdo rrëshqitjen' : 'Ndalo rrëshqitjen';
        if (iconPause) iconPause.classList.toggle('hidden', userPaused);
        if (iconPlay)  iconPlay.classList.toggle('hidden', !userPaused);
        if (userPaused) { pause(); } else { resume(); }
      });
      // With reduced motion there is no autoplay to stop, so the control is meaningless.
      if (reduce) toggleBtn.remove();
    }

    ['mouseenter','focusin','touchstart'].forEach(function(ev){
      wrap.addEventListener(ev, pause, { passive: true });
    });
    // touchend/touchcancel matter: touch devices do not reliably fire mouseleave, so
    // without them a single tap would pause the carousel permanently.
    ['mouseleave','focusout','touchend','touchcancel'].forEach(function(ev){
      wrap.addEventListener(ev, resume, { passive: true });
    });

    if (reduce) {
      track.classList.add('is-snapping'); // no autoplay to conflict with
    } else {
      window.requestAnimationFrame(step);
    }
  })();
</script>
<?php endif; ?>
