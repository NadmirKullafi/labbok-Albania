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
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,400&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,300;1,9..40,400&display=swap" rel="stylesheet">
  <script>
    tailwind.config = {
      theme: { extend: {
        fontFamily: {
          sans:  ['DM Sans', 'sans-serif'],
          serif: ['Cormorant Garamond', 'Georgia', 'serif'],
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
        }
      }}
    }
  </script>
  <style>
    /* BR micro-typography */
    body { letter-spacing: 0.01em; }
    .nav-link {
      font-size: 11px;
      font-weight: 500;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: #2a2118;
      transition: opacity .15s;
    }
    .nav-link:hover { opacity: .55; }
    /* Card hover lift — matches BR subtle scale */
    .product-card img { transition: transform .4s ease; }
    .product-card:hover img { transform: scale(1.03); }
  </style>
</head>
<body class="bg-white text-ink font-sans antialiased min-h-screen flex flex-col">
<?php $cc = cart_count(); $wc = wishlist_count(); ?>

<!-- Announcement bar -->
<div class="bg-clay text-white/90 text-center text-[11px] tracking-[0.16em] uppercase py-2.5 px-4">
  Transport falas për porositë mbi 5.000 L · Organike · Pa mizori · E çmuar ndërkombëtarisht
</div>

<header id="siteHeader" class="border-b border-line bg-white sticky top-0 z-30 transition-transform duration-300">
  <div class="max-w-[1400px] mx-auto px-6 h-[60px] flex items-center justify-between gap-4">

    <!-- Left: hamburger (mobile) + desktop nav -->
    <div class="flex items-center gap-8">
      <!-- Mobile hamburger -->
      <button id="navToggle" aria-label="Menu" class="md:hidden flex flex-col justify-center items-center gap-[5px] w-8">
        <span class="block w-5 h-px bg-ink transition-all"></span>
        <span class="block w-5 h-px bg-ink transition-all"></span>
        <span class="block w-5 h-px bg-ink transition-all"></span>
      </button>

      <!-- Desktop nav links -->
      <nav class="hidden md:flex items-center gap-7">
        <a href="<?= url('/shop.php') ?>" class="nav-link">Dyqani</a>
        <a href="<?= url('/shop.php?cat=face-care') ?>" class="nav-link">Fytyra</a>
        <a href="<?= url('/shop.php?cat=body-care') ?>" class="nav-link">Trupi</a>
        <a href="<?= url('/about.php') ?>" class="nav-link">Labbok</a>
        <a href="<?= url('/contact.php') ?>" class="nav-link">Kontakt</a>
        <?php if (is_staff()): ?>
          <a href="<?= url('/admin/index.php') ?>" class="nav-link">Admin</a>
        <?php endif; ?>
      </nav>
    </div>

    <!-- Centre: Logo -->
    <a href="<?= url('/index.php') ?>" class="absolute left-1/2 -translate-x-1/2 whitespace-nowrap">
      <img src="<?= url('/assets/logo.webp') ?>" alt="LABBOK" class="h-8 w-auto">
    </a>

    <!-- Right: search + wishlist + cart + more -->
    <div class="flex items-center gap-5">
      <a href="<?= url('/shop.php') ?>" aria-label="Kërko" class="nav-link hidden sm:flex items-center">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
          <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
        </svg>
      </a>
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
      <a href="<?= url('/cart.php') ?>" class="nav-link flex items-center gap-1">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>
        </svg>
        <?php if ($cc): ?>
          <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-ink text-white text-[9px] font-semibold"><?= $cc ?></span>
        <?php endif; ?>
      </a>
      <!-- Quick-access trigger: two dots reveal the utility panel below -->
      <button id="quickDots" aria-label="Më shumë" aria-expanded="false" class="nav-link flex flex-col items-center justify-center gap-[3px] w-6 h-6">
        <span class="block w-[3px] h-[3px] rounded-full bg-ink"></span>
        <span class="block w-[3px] h-[3px] rounded-full bg-ink"></span>
      </button>
    </div>
  </div>

  <!-- Quick-access utility panel (opens on the two-dot trigger) -->
  <div id="quickPanel" class="hidden border-t border-line bg-white">
    <div class="max-w-[1400px] mx-auto px-6 py-6 grid gap-8 sm:grid-cols-2 lg:grid-cols-5">
      <form action="<?= url('/shop.php') ?>" method="get" class="lg:col-span-2">
        <h3 class="text-[11px] uppercase tracking-[0.12em] font-semibold text-ink/40 mb-3">Kërkim i shpejtë</h3>
        <div class="relative">
          <input type="text" name="q" placeholder="Çfarë po kërkon?" class="w-full border border-line px-4 py-3 pr-11 text-[13px] text-ink focus:outline-none focus:border-ink transition-colors">
          <button aria-label="Kërko" class="absolute right-0 top-0 h-full w-11 flex items-center justify-center text-ink/50 hover:text-ink transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
            </svg>
          </button>
        </div>
      </form>
      <div>
        <h3 class="text-[11px] uppercase tracking-[0.12em] font-semibold text-ink/40 mb-3">Llogaria</h3>
        <?php if ($u): ?>
          <a href="<?= url('/account/index.php') ?>" class="block text-[13px] text-ink hover:opacity-60 transition-opacity mb-2">Llogaria ime</a>
          <a href="<?= url('/auth/logout.php') ?>" class="block text-[13px] text-ink/60 hover:opacity-60 transition-opacity">Dil</a>
        <?php else: ?>
          <a href="<?= url('/auth/login.php') ?>" class="block text-[13px] text-ink hover:opacity-60 transition-opacity mb-2">Hyr</a>
          <a href="<?= url('/auth/register.php') ?>" class="block text-[13px] text-ink/60 hover:opacity-60 transition-opacity">Regjistrohu</a>
        <?php endif; ?>
      </div>
      <div>
        <h3 class="text-[11px] uppercase tracking-[0.12em] font-semibold text-ink/40 mb-3">Shporta & të preferuarat</h3>
        <a href="<?= url('/cart.php') ?>" class="block text-[13px] text-ink hover:opacity-60 transition-opacity mb-2">Shporta ime<?= $cc ? ' (' . $cc . ')' : '' ?></a>
        <a href="<?= url('/wishlist.php') ?>" class="block text-[13px] text-ink hover:opacity-60 transition-opacity">★ Të preferuarat<?= $wc ? ' (' . $wc . ')' : '' ?></a>
      </div>
      <div>
        <h3 class="text-[11px] uppercase tracking-[0.12em] font-semibold text-ink/40 mb-3">Na gjeni</h3>
        <a href="<?= url('/index.php#na-gjeni') ?>" class="block text-[13px] text-ink hover:opacity-60 transition-opacity mb-2">Vendodhja jonë →</a>
        <a href="<?= url('/shop.php') ?>" class="block text-[13px] text-ink/60 hover:opacity-60 transition-opacity">Të rejat</a>
        <span class="inline-block mt-2 text-[10px] uppercase tracking-[0.1em] text-gold">Online Exclusive</span>
      </div>
    </div>
  </div>
  <script>
    (function(){
      var d=document.getElementById('quickDots'),p=document.getElementById('quickPanel');
      if(!d||!p)return;
      d.addEventListener('click',function(){
        var open=p.classList.toggle('hidden')===false;
        d.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      document.addEventListener('keydown',function(e){ if(e.key==='Escape'){ p.classList.add('hidden'); d.setAttribute('aria-expanded','false'); } });
    })();
  </script>

  <!-- Mobile slide-down menu -->
  <nav id="mobileNav" class="hidden border-t border-line bg-white">
    <div class="px-6 py-4 flex flex-col gap-0 text-[12px] uppercase tracking-[0.08em] font-medium text-ink">
      <a href="<?= url('/shop.php') ?>" class="py-3 border-b border-line/60 hover:opacity-50 transition-opacity">Dyqani</a>
      <a href="<?= url('/shop.php?cat=face-care') ?>" class="py-3 border-b border-line/60 hover:opacity-50 transition-opacity">Fytyra</a>
      <a href="<?= url('/shop.php?cat=body-care') ?>" class="py-3 border-b border-line/60 hover:opacity-50 transition-opacity">Trupi</a>
      <a href="<?= url('/about.php') ?>" class="py-3 border-b border-line/60 hover:opacity-50 transition-opacity">Labbok</a>
      <a href="<?= url('/contact.php') ?>" class="py-3 border-b border-line/60 hover:opacity-50 transition-opacity">Kontakt</a>
      <?php if (is_staff()): ?>
        <a href="<?= url('/admin/index.php') ?>" class="py-3 border-b border-line/60 hover:opacity-50 transition-opacity">Admin</a>
      <?php endif; ?>
      <?php if ($u): ?>
        <a href="<?= url('/account/index.php') ?>" class="py-3 border-b border-line/60 hover:opacity-50 transition-opacity">Llogaria</a>
        <a href="<?= url('/auth/logout.php') ?>" class="py-3 hover:opacity-50 transition-opacity">Dil</a>
      <?php else: ?>
        <a href="<?= url('/auth/login.php') ?>" class="py-3 hover:opacity-50 transition-opacity">Hyr</a>
      <?php endif; ?>
    </div>
  </nav>
  <script>
    (function(){
      var b=document.getElementById('navToggle'),m=document.getElementById('mobileNav');
      if(b&&m)b.addEventListener('click',function(){ m.classList.toggle('hidden'); });
    })();
  </script>
  <script>
    (function(){
      var header = document.getElementById('siteHeader');
      if (!header) return;
      var lastScroll = window.scrollY;
      var ticking = false;
      window.addEventListener('scroll', function(){
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(function(){
          var current = window.scrollY;
          if (current > lastScroll && current > header.offsetHeight) {
            header.classList.add('-translate-y-full');
          } else {
            header.classList.remove('-translate-y-full');
          }
          lastScroll = current;
          ticking = false;
        });
      }, { passive: true });
    })();
  </script>
</header>

<main class="flex-1 w-full">
<?php if ($flash): ?>
  <div class="max-w-[1400px] mx-auto px-6 mt-4">
    <div class="px-4 py-3 text-sm <?= $flash['type'] === 'err' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-green-50 text-green-800 border border-green-200' ?>">
      <?= h($flash['msg']) ?>
    </div>
  </div>
<?php endif; ?>
