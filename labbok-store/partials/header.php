<?php
/** Shared page head + top nav. Expects app.php already loaded. $pageTitle optional. */
$u = current_user();
$flash = flash();
?>
<!doctype html>
<html lang="sq">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= isset($pageTitle) ? h($pageTitle) . ' · ' : '' ?><?= h(SITE_NAME) ?></title>
  <?php /* Pages may set $pageDescription before requiring this partial; otherwise the
           brand default is used. Without any description search engines invent their own
           snippet from whatever text they find first. */ ?>
  <meta name="description" content="<?= h($pageDescription ?? 'LABBOK — formula organike për kujdesin e lëkurës: serume, kremra, pastrues dhe maska. Rezultate që i sheh dhe i ndjen.') ?>">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <?php /* One neutral, light grotesque site-wide — the airy, uppercase, widely-tracked
           premium-minimal look (Aesop / Biologique Recherche). Inter is the free stand-in
           for the paid Söhne. There is deliberately NO serif in this design: the `serif`
           stack points at Inter too, so every existing `font-serif` display heading renders
           in the same sans and is restyled to light-uppercase-tracked in the <style> below.
           To adopt real Söhne later, self-host it and set it first in both stacks. */ ?>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@200;300;400;500&display=swap" rel="stylesheet">
  <script>
    tailwind.config = {
      theme: { extend: {
        fontFamily: {
          sans:  ['Inter', 'system-ui', 'sans-serif'],
          serif: ['Inter', 'system-ui', 'sans-serif'],
        },
        colors: {
          // BR-inspired palette — keep old names so existing code compiles
          ink:     '#2a2118',
          navy:    '#2a2118',
          paper:   '#ffffff',
          mist:    '#f3efe8',
          line:    '#e3ddd2',
          gold:    '#9c8052',
          goldink: '#6f5a3a',
          sale:    '#b24a3c',
          dark:    '#f7f3ec',
          clay:    '#3d3024',  // dark-brown footer / bands
          sand:    '#f3ede3',  // warm section background
          nude:    '#e8ddd0',  // carousel band — one step deeper than sand
        }
      }}
    }
  </script>
  <style>
    /* ── Premium-minimal typography (Aesop / BR): one light grotesque, airy tracking,
       uppercase display headings. Applied centrally so every storefront page inherits it. ── */
    body {
      /* Base body/text sits at 400, not 300. Light Inter (300) renders soft and grey
         under Windows' greyscale anti-aliasing, so both the readable copy here and the
         serif DISPLAY headings below sit at regular (400) for a crisper on-screen result;
         the airy premium look now comes from the wide tracking + uppercase, not thin weight. */
      font-weight: 400;
      letter-spacing: 0.015em;
      -webkit-font-smoothing: antialiased;
    }
    /* Every display heading already carries `font-serif`; repurpose that hook as the
       uppercase-tracked treatment. Element+class specificity (0,1,1) beats the inline
       Tailwind utilities (0,1,0) like tracking-[…]/font-light, so this centrally sets the
       weight for every display heading (hero, page + section titles) — no per-page edits,
       and it overrides the inline `font-light` on the hero <h1>. Weight is 400, not 300:
       light Inter reads soft/grey on Windows, so crispness comes first; the airy feel is
       carried by the wide 0.06em tracking + uppercase. */
    h1.font-serif, h2.font-serif, h3.font-serif, h4.font-serif {
      font-weight: 400;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      line-height: 1.15;
    }
    /* No italics in this look — neutralise the emphasised hero line. */
    h1.font-serif em, h2.font-serif em, h3.font-serif em { font-style: normal; }
    /* Section eyebrows and small labels: keep them airy and light. */
    .nav-link {
      font-size: 11px;
      font-weight: 400;
      letter-spacing: 0.12em;
      text-transform: uppercase;
      color: #2a2118;
      transition: opacity .15s;
    }
    .nav-link:hover { opacity: .55; }
    /* Card hover lift — matches BR subtle scale */
    .product-card img { transition: transform .4s ease; }
    .product-card:hover img { transform: scale(1.03); }

    /* ── Fixed top stack: transparent over a hero, solid otherwise ── */
    #siteTop { --top-fg: #ffffff; }
    #siteTop.is-solid,
    #siteTop.search-open,
    #siteTop:hover,
    #siteTop:focus-within { --top-fg: #2a2118; }

    /* The transparent-state scrim is the inverse of .top-bg: visible while transparent,
       gone once the solid plate arrives. */
    #siteTop .top-scrim { opacity: 1; transition: opacity .3s ease; }
    #siteTop.is-solid .top-scrim,
    #siteTop.search-open .top-scrim,
    #siteTop:hover .top-scrim,
    #siteTop:focus-within .top-scrim { opacity: 0; }

    #siteTop .top-bg { opacity: 0; transition: opacity .3s ease; }
    #siteTop.is-solid .top-bg,
    #siteTop.search-open .top-bg,
    #siteTop:hover .top-bg,
    #siteTop:focus-within .top-bg { opacity: 1; }

    #siteTop .top-fg,
    #siteTop .nav-link { color: var(--top-fg); transition: color .3s ease; }
    #siteTop .top-line { background: var(--top-fg); transition: background .3s ease; }

    /* logo.webp is dark artwork; invert it to white while the bar is transparent */
    #siteTop .logo { filter: brightness(0) invert(1); transition: filter .3s ease; }
    #siteTop.is-solid .logo,
    #siteTop.search-open .logo,
    #siteTop:hover .logo,
    #siteTop:focus-within .logo { filter: none; }

    /* ── Drawer: two panes (rubrics | that rubric's links) ──
       Below md the track is twice the drawer width and slides, so a phone shows one pane at
       a time. From md up both panes sit side by side and the track never moves. */
    #navDrawer .nav-track { display: flex; height: 100%; width: 200%; transition: transform .3s ease; }
    #navDrawer .nav-pane  { flex: 0 0 50%; width: 50%; }
    #navDrawer.sub-open .nav-track { transform: translateX(-50%); }
    @media (min-width: 768px) {
      #navDrawer .nav-track,
      #navDrawer.sub-open .nav-track { width: 100%; transform: none; }
    }
    #navDrawer .nav-rubric {
      display: flex; align-items: center; justify-content: space-between; gap: 1rem;
      width: 100%; text-align: left; padding: .62rem 0;
      font-size: 15px; letter-spacing: .05em; text-transform: uppercase;
      color: #8b8279; transition: color .15s;
    }
    #navDrawer .nav-rubric:hover { color: #2a2118; }
    #navDrawer .nav-rubric.is-active {
      color: #2a2118; text-decoration: underline; text-underline-offset: 5px; text-decoration-thickness: 1px;
    }
    /* Only the selected rubric's list is mounted in the second pane. */
    #navDrawer .nav-sub { display: none; }
    #navDrawer .nav-sub.is-open { display: block; }

    /* ── Hero ── */
    @keyframes heroDrift { from { transform: scale(1); } to { transform: scale(1.06); } }
    .hero-media { animation: heroDrift 22s ease-in-out infinite alternate; will-change: transform; }

    /* ── Featured carousel ── */
    /* Snapping is OFF while the autoplay loop owns the scroll: it advances scrollLeft by
       sub-pixel steps, and `mandatory` snapping drags every step back to the current snap
       point, freezing the carousel. The JS adds .is-snapping whenever autoplay is paused
       (hover/focus/touch) or never starts (reduced motion), so user gestures still snap. */
    #featuredTrack { scrollbar-width: none; -ms-overflow-style: none; scroll-snap-type: none; }
    #featuredTrack.is-snapping { scroll-snap-type: x proximity; }
    #featuredTrack::-webkit-scrollbar { display: none; }

    @media (prefers-reduced-motion: reduce) {
      .hero-media { animation: none; }
      html { scroll-behavior: auto; }
    }
  </style>
</head>
<body class="bg-white text-ink font-sans antialiased min-h-screen flex flex-col">
<?php $cc = cart_count(); $wc = wishlist_count(); ?>

<?php $heroHeader = $heroHeader ?? false; ?>
<header id="siteTop" class="fixed top-0 inset-x-0 z-40<?= $heroHeader ? '' : ' is-solid' ?>">

  <?php /* The hero's directional scrim is fully transparent past ~82% of the width, which is
           exactly where the cart/wishlist icons sit — they measured 2.59:1 over the light
           Verë photo, below the 3:1 WCAG needs for graphical controls. The top stack therefore
           carries its own full-width scrim while transparent, faded out the moment the solid
           plate takes over. First child so the positioned rows below still paint on top. */ ?>
  <div class="top-scrim absolute inset-x-0 top-0 h-[98px] pointer-events-none"
       style="background:linear-gradient(180deg,rgba(0,0,0,.45) 0%,rgba(0,0,0,.22) 60%,rgba(0,0,0,0) 100%);"></div>

  <!-- Announcement bar — text stays white in both states; only the clay plate fades in -->
  <div class="relative h-[38px] flex items-center justify-center px-4">
    <div class="top-bg absolute inset-0 bg-clay"></div>
    <p class="relative text-white/90 text-center text-[10px] sm:text-[11px] tracking-[0.16em] uppercase whitespace-nowrap overflow-hidden text-ellipsis">
      Transport falas për porositë mbi 5.000 L · Organike · Pa mizori · E çmuar ndërkombëtarisht
    </p>
  </div>

  <!-- Nav row -->
  <div class="relative h-[60px]">
    <div class="top-bg absolute inset-0 bg-white border-b border-line"></div>
    <div class="relative max-w-[1400px] mx-auto px-6 h-full flex items-center justify-between gap-4">

      <!-- Left: 3-line menu button opens the side drawer -->
      <div class="flex items-center">
        <button id="navToggle" aria-label="Menu" aria-controls="navDrawer" aria-expanded="false"
                class="flex items-center gap-2.5 group">
          <span class="flex flex-col justify-center gap-[5px] w-5">
            <span class="top-line block w-5 h-px transition-all"></span>
            <span class="top-line block w-5 h-px transition-all"></span>
            <span class="top-line block w-5 h-px transition-all"></span>
          </span>
          <span class="hidden sm:inline nav-link">Menu</span>
        </button>
      </div>

      <!-- Centre: Logo -->
      <a href="<?= url('/index.php') ?>" class="absolute left-1/2 -translate-x-1/2 whitespace-nowrap">
        <img src="<?= url('/assets/logo.webp') ?>" alt="LABBOK" class="logo h-8 w-auto">
      </a>

      <!-- Right: search + account + wishlist + cart -->
      <div class="flex items-center gap-5">
        <button type="button" id="searchToggle" aria-label="Kërko" aria-expanded="false" class="nav-link hidden sm:flex items-center">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
          </svg>
        </button>
        <?php if ($u): ?>
          <a href="<?= url('/account/index.php') ?>" class="nav-link hidden md:block">Llogaria</a>
          <a href="<?= url('/auth/logout.php') ?>" class="nav-link hidden md:block">Dil</a>
        <?php else: ?>
          <a href="<?= url('/auth/login.php') ?>" class="nav-link hidden md:block">Hyr</a>
        <?php endif; ?>
        <a href="<?= url('/wishlist.php') ?>" aria-label="Të preferuarat" class="nav-link flex items-center gap-1">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/>
          </svg>
          <?php if ($wc): ?>
            <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-gold text-white text-[9px] font-semibold"><?= $wc ?></span>
          <?php endif; ?>
        </a>
        <a href="<?= url('/cart.php') ?>" aria-label="Shporta" class="nav-link flex items-center gap-1">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>
          </svg>
          <?php if ($cc): ?>
            <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-ink text-white text-[9px] font-semibold"><?= $cc ?></span>
          <?php endif; ?>
        </a>
      </div>
    </div>
  </div>

  <!-- Search dropdown (opens on the magnifier icon) -->
  <div id="searchPanel" class="hidden border-t border-line bg-white">
    <div class="max-w-[1400px] mx-auto px-6 py-6">
      <div class="relative max-w-xl mx-auto">
        <input type="text" id="searchInput" placeholder="Çfarë po kërkon?" autocomplete="off"
          class="w-full border border-line px-4 py-3 pr-11 text-[13px] text-ink focus:outline-none focus:border-ink transition-colors">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 absolute right-4 top-1/2 -translate-y-1/2 text-ink/40 pointer-events-none">
          <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
        </svg>
      </div>
      <div id="searchResults" class="max-w-xl mx-auto mt-3 hidden divide-y divide-line border border-line"></div>
    </div>
  </div>
  <script>
    (function(){
      var toggle = document.getElementById('searchToggle'),
          panel  = document.getElementById('searchPanel'),
          input  = document.getElementById('searchInput'),
          results = document.getElementById('searchResults'),
          base   = <?= json_encode(BASE_URL) ?>,
          debounceTimer = null,
          activeRequest = null;
      if (!toggle || !panel || !input || !results) return;

      function open(){
        panel.classList.remove('hidden');
        toggle.setAttribute('aria-expanded', 'true');
        document.getElementById('siteTop').classList.add('search-open');
        input.focus();
      }
      function close(){
        panel.classList.add('hidden');
        toggle.setAttribute('aria-expanded', 'false');
        document.getElementById('siteTop').classList.remove('search-open');
        results.classList.add('hidden');
        results.innerHTML = '';
        input.value = '';
      }
      toggle.addEventListener('click', function(){
        panel.classList.contains('hidden') ? open() : close();
      });
      document.addEventListener('keydown', function(e){
        if (e.key === 'Escape') close();
      });

      function render(items, query){
        // Built via DOM APIs (not innerHTML string-concat) so product names —
        // which come from the DB and could contain arbitrary text — are always
        // inserted as text, never parsed as HTML.
        results.innerHTML = '';
        if (!items.length){
          var empty = document.createElement('p');
          empty.className = 'px-4 py-3 text-[13px] text-ink/50';
          empty.textContent = 'Asnjë produkt nuk u gjet.';
          results.appendChild(empty);
          results.classList.remove('hidden');
          return;
        }
        items.forEach(function(p){
          var a = document.createElement('a');
          a.href = p.url;
          a.className = 'flex items-center gap-3 px-4 py-2.5 hover:bg-mist transition-colors';

          if (p.img) {
            var img = document.createElement('img');
            img.src = p.img;
            img.alt = '';
            img.className = 'w-10 h-10 object-cover shrink-0';
            a.appendChild(img);
          } else {
            var ph = document.createElement('span');
            ph.className = 'w-10 h-10 shrink-0 bg-mist';
            a.appendChild(ph);
          }

          var name = document.createElement('span');
          name.className = 'text-[13px] text-ink flex-1';
          name.textContent = p.name;
          a.appendChild(name);

          var price = document.createElement('span');
          price.className = 'text-[12px] text-ink/50';
          price.textContent = p.price;
          a.appendChild(price);

          results.appendChild(a);
        });

        var seeAll = document.createElement('a');
        seeAll.href = base + '/shop.php?q=' + encodeURIComponent(query);
        seeAll.className = 'block px-4 py-2.5 text-[11px] uppercase tracking-[0.1em] text-center text-ink/60 hover:text-ink transition-colors';
        seeAll.textContent = 'Shiko të gjitha rezultatet →';
        results.appendChild(seeAll);

        results.classList.remove('hidden');
      }

      input.addEventListener('input', function(){
        var query = input.value.trim();
        clearTimeout(debounceTimer);
        if (query.length < 1){
          results.classList.add('hidden');
          results.innerHTML = '';
          return;
        }
        debounceTimer = setTimeout(function(){
          if (activeRequest) activeRequest.abort();
          activeRequest = new AbortController();
          fetch(base + '/search-suggest.php?q=' + encodeURIComponent(query), { signal: activeRequest.signal })
            .then(function(r){ return r.json(); })
            .then(function(items){ render(items, query); })
            .catch(function(err){ if (err.name !== 'AbortError') results.classList.add('hidden'); });
        }, 250);
      });

      input.addEventListener('keydown', function(e){
        if (e.key === 'Enter') {
          window.location.href = base + '/shop.php?q=' + encodeURIComponent(input.value.trim());
        }
      });
    })();
  </script>

  <?php
    /* Drawer navigation, grouped into rubrics. Each entry either links straight out (no
       `items`) or opens its children in the drawer's second pane. */
    $navConcerns = [];
    try {
        /* Same rule as the homepage tiles: only concerns that actually have something to
           show, so the menu can never offer a rubric that leads to an empty result page. */
        $navConcerns = db()->query(
            'SELECT c.name, c.slug FROM ' . tbl('concerns') . ' c
              WHERE c.is_active = 1
                AND EXISTS (SELECT 1 FROM ' . tbl('product_concerns') . ' pc
                              JOIN ' . tbl('products') . ' p ON p.id = pc.product_id
                             WHERE pc.concern_id = c.id AND p.is_published = 1)
              ORDER BY c.sort_order'
        )->fetchAll();
    } catch (Throwable $e) {
        /* The header renders on every page, including a deployment that has not run the
           concerns migration yet. A missing table must cost the menu one rubric, not the
           whole site. */
        $navConcerns = [];
    }

    $mkCat  = fn(array $m) => array_map(
        fn($slug, $label) => ['label' => $label, 'href' => url('/shop.php?cat=' . $slug)],
        array_values($m), array_keys($m)
    );

    $navGroups = [['key' => 'all', 'label' => 'Të gjitha produktet', 'href' => url('/shop.php'), 'items' => []]];
    if ($navConcerns) {
        $navGroups[] = ['key' => 'concern', 'label' => 'Sipas shqetësimit', 'items' => array_map(
            fn($c) => ['label' => $c['name'], 'href' => url('/shop.php?concern=' . urlencode($c['slug']))],
            $navConcerns
        )];
    }
    $navGroups[] = ['key' => 'face', 'label' => 'Kujdesi i fytyrës', 'items' => $mkCat([
        'Fytyra' => 'face-care', 'Serume & trajtime' => 'serums-treatments', 'Sy' => 'eye-care',
        'Pastrues' => 'cleansers', 'Maska' => 'masks', 'Mjegull & tonik' => 'mists-tonics',
        'Buzë' => 'lip-care',
    ])];
    $navGroups[] = ['key' => 'body', 'label' => 'Trupi & mbrojtja', 'items' => $mkCat([
        'Trupi' => 'body-care', 'Vajra esencialë' => 'essential-oils', 'Mbrojtje nga dielli' => 'sun-care',
    ])];
    $navGroups[] = ['key' => 'collections', 'label' => 'Koleksione', 'items' => [
        ['label' => 'Oferta',           'href' => url('/shop.php?offer=1')],
        ['label' => 'Set & Bundle',     'href' => url('/shop.php?bundle=1')],
        ['label' => 'Online Exclusive', 'href' => url('/shop.php?exclusive=1'), 'star' => true],
        ['label' => 'Të reja',          'href' => url('/shop.php?new=1')],
    ]];
    $labbokItems = [
        ['label' => 'Rreth nesh', 'href' => url('/about.php')],
        ['label' => 'Kontakt',    'href' => url('/contact.php')],
    ];
    if (is_staff()) { $labbokItems[] = ['label' => 'Admin', 'href' => url('/admin/index.php'), 'staff' => true]; }
    $navGroups[] = ['key' => 'labbok', 'label' => 'LABBOK', 'items' => $labbokItems];

    // The rubric shown by default when the drawer opens on a wide screen.
    $navFirstGroup = '';
    foreach ($navGroups as $g) { if (!empty($g['items'])) { $navFirstGroup = $g['key']; break; } }
  ?>
  <!-- Off-canvas side drawer + overlay -->
  <div id="navOverlay" class="fixed inset-0 bg-ink/40 opacity-0 pointer-events-none transition-opacity duration-300 z-40"></div>
  <?php /* `inert` must track aria-hidden. -translate-x-full only moves the drawer off-screen;
           without inert its ~21 links stay in the tab order, so a keyboard user tabs through
           21 invisible stops on every page, while aria-hidden hides those same nodes from
           screen readers — focus landing where AT cannot follow. */ ?>
  <aside id="navDrawer" aria-hidden="true" inert
         class="fixed top-0 left-0 h-full w-[88%] max-w-[380px] md:w-[720px] md:max-w-[92vw] bg-white z-50 shadow-2xl -translate-x-full transition-transform duration-300 ease-out flex flex-col">
    <div class="flex items-center justify-between px-6 h-[60px] border-b border-line shrink-0">
      <span class="text-[11px] uppercase tracking-[0.2em] text-ink/50">Menu</span>
      <button id="navClose" aria-label="Mbyll" class="text-ink/60 hover:text-ink transition-colors">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
      </button>
    </div>

    <?php /* Two panes: rubrics on the left, the selected rubric's links on the right. Above
             `md` both are visible side by side; below it the track is twice the drawer width
             and slides across, so a phone shows one pane at a time with a back control. */ ?>
    <div class="flex-1 min-h-0 overflow-hidden">
      <div class="nav-track">
        <nav class="nav-pane overflow-y-auto px-6 py-7 md:border-r md:border-line flex flex-col">
          <?php foreach ($navGroups as $g): ?>
            <?php if (empty($g['items'])): ?>
              <a href="<?= h($g['href']) ?>" class="nav-rubric"><?= h($g['label']) ?></a>
            <?php else: ?>
              <button type="button" class="nav-rubric" data-group="<?= h($g['key']) ?>"
                      aria-expanded="false" aria-controls="navsub-<?= h($g['key']) ?>">
                <span><?= h($g['label']) ?></span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-4 h-4 shrink-0">
                  <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/>
                </svg>
              </button>
            <?php endif; ?>
          <?php endforeach; ?>

          <div class="mt-auto pt-10 flex flex-col gap-3 text-[13px]">
            <a href="<?= url('/contact.php') ?>" class="text-ink/70 hover:text-ink transition-colors">Na kontakto</a>
            <a href="<?= url('/index.php#na-gjeni') ?>" class="text-ink/70 hover:text-ink transition-colors">Na gjeni</a>
            <span class="text-ink/45">Shteti/Rajoni: Shqipëri</span>
          </div>
        </nav>

        <div class="nav-pane overflow-y-auto px-6 py-7 bg-white">
          <button type="button" id="navBack"
                  class="md:hidden inline-flex items-center gap-2 mb-6 text-[11px] uppercase tracking-[0.16em] text-ink/60 hover:text-ink transition-colors">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="w-4 h-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="m15 19-7-7 7-7"/>
            </svg>
            Mbrapa
          </button>
          <?php foreach ($navGroups as $g): if (empty($g['items'])) continue; ?>
            <ul id="navsub-<?= h($g['key']) ?>" data-sub="<?= h($g['key']) ?>" class="nav-sub">
              <?php foreach ($g['items'] as $it): ?>
                <li>
                  <a href="<?= h($it['href']) ?>"
                     class="block py-2 text-[14px] <?= !empty($it['staff']) ? 'text-gold' : 'text-ink/75 hover:text-ink' ?> transition-colors">
                    <?= h($it['label']) ?><?= !empty($it['star']) ? ' <span class="text-[9px] text-gold align-middle">★</span>' : '' ?>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="border-t border-line px-6 py-4 shrink-0 flex items-center gap-5 text-[13px]">
      <?php if ($u): ?>
        <a href="<?= url('/account/index.php') ?>" class="text-ink hover:opacity-60 transition-opacity">Llogaria</a>
        <a href="<?= url('/auth/logout.php') ?>" class="text-ink/60 hover:opacity-60 transition-opacity">Dil</a>
      <?php else: ?>
        <a href="<?= url('/auth/login.php') ?>" class="text-ink hover:opacity-60 transition-opacity">Hyr</a>
        <a href="<?= url('/auth/register.php') ?>" class="text-ink/60 hover:opacity-60 transition-opacity">Regjistrohu</a>
      <?php endif; ?>
      <a href="<?= url('/wishlist.php') ?>" class="ml-auto inline-flex items-center gap-1 text-ink/70 hover:text-ink transition-colors">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3.5 h-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
        Të preferuarat<?= $wc ? ' (' . $wc . ')' : '' ?>
      </a>
    </div>
  </aside>
  <script>
    (function(){
      var btn=document.getElementById('navToggle'),
          drawer=document.getElementById('navDrawer'),
          overlay=document.getElementById('navOverlay'),
          closeBtn=document.getElementById('navClose');
      if(!btn||!drawer||!overlay)return;
      function open(){
        drawer.classList.remove('-translate-x-full');
        overlay.classList.remove('opacity-0','pointer-events-none');
        // Drop inert BEFORE moving focus in — an inert subtree cannot hold focus.
        drawer.removeAttribute('inert');
        drawer.setAttribute('aria-hidden','false'); btn.setAttribute('aria-expanded','true');
        document.body.style.overflow='hidden';
        if(closeBtn) closeBtn.focus();
      }
      function close(){
        drawer.classList.add('-translate-x-full');
        overlay.classList.add('opacity-0','pointer-events-none');
        // Order matters: setting inert while focus is inside blurs to <body>, so return
        // focus to the toggle afterwards rather than stranding the keyboard user.
        drawer.setAttribute('inert','');
        drawer.setAttribute('aria-hidden','true'); btn.setAttribute('aria-expanded','false');
        document.body.style.overflow='';
        btn.focus();
      }
      btn.addEventListener('click', open);
      overlay.addEventListener('click', close);
      if(closeBtn) closeBtn.addEventListener('click', close);
      document.addEventListener('keydown', function(e){
        // On a phone the second pane is open over the first, so Escape should step back to
        // the rubric list before it closes the whole drawer.
        if(e.key!=='Escape') return;
        if(drawer.classList.contains('sub-open') && !wide()) { drawer.classList.remove('sub-open'); return; }
        close();
      });

      // ── Rubric panes ────────────────────────────────────────────────
      var rubrics = drawer.querySelectorAll('[data-group]'),
          subs    = drawer.querySelectorAll('[data-sub]'),
          back    = document.getElementById('navBack'),
          first   = <?= json_encode($navFirstGroup) ?>;
      function wide(){ return window.matchMedia('(min-width: 768px)').matches; }
      function activate(key){
        rubrics.forEach(function(b){
          var on = b.getAttribute('data-group') === key;
          b.classList.toggle('is-active', on);
          b.setAttribute('aria-expanded', on ? 'true' : 'false');
        });
        subs.forEach(function(s){ s.classList.toggle('is-open', s.getAttribute('data-sub') === key); });
      }
      rubrics.forEach(function(b){
        b.addEventListener('click', function(){
          activate(b.getAttribute('data-group'));
          if(!wide()) drawer.classList.add('sub-open');   // slide to the second pane
        });
        // Pointer only, and only where both panes are visible: on a phone this would fire
        // from the tap itself and skip the click handler's slide.
        b.addEventListener('mouseenter', function(){ if(wide()) activate(b.getAttribute('data-group')); });
      });
      if(back) back.addEventListener('click', function(){ drawer.classList.remove('sub-open'); });
      if(first) activate(first);                         // the wide layout is never blank
      // Reopening should not land the user mid-slide on a rubric they picked last time.
      btn.addEventListener('click', function(){ drawer.classList.remove('sub-open'); });
    })();
  </script>
  <script>
    (function(){
      var top = document.getElementById('siteTop');
      if (!top || top.classList.contains('is-solid')) return; // non-hero pages are permanently solid
      var ticking = false;
      function sync(){
        top.classList.toggle('is-solid', window.scrollY > 60);
        ticking = false;
      }
      window.addEventListener('scroll', function(){
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(sync);
      }, { passive: true });
      sync(); // handle a reload partway down the page
    })();
  </script>
</header>

<?php if (!$heroHeader): ?>
  <div class="h-[98px]" aria-hidden="true"></div>
<?php endif; ?>

<main class="flex-1 w-full">
<?php if ($flash): ?>
  <?php /* Hero pages have no 98px spacer, so without an explicit offset this block —
           the first thing in <main> — renders underneath the fixed header, invisible. */ ?>
  <div class="max-w-[1400px] mx-auto px-6 <?= $heroHeader ? 'pt-[110px]' : 'mt-4' ?>">
    <div class="px-4 py-3 text-sm <?= $flash['type'] === 'err' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-green-50 text-green-800 border border-green-200' ?>">
      <?= h($flash['msg']) ?>
    </div>
  </div>
<?php endif; ?>
