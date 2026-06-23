<?php
/** Shared page head + top nav. Expects app.php already loaded. $pageTitle optional. */
$u = current_user();
$flash = flash();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= isset($pageTitle) ? h($pageTitle) . ' · ' : '' ?><?= h(SITE_NAME) ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <script>
    tailwind.config = {
      theme: { extend: {
        // 'serif' slot now carries a clean luxury sans (Jost) for display headings.
        fontFamily: { serif: ['Jost','sans-serif'], sans: ['Inter','sans-serif'] },
        // Original LABBOK palette: warm cream with a gold accent.
        colors: { ink:'#262421', gold:'#b89a68', goldink:'#8a6d3f', paper:'#faf8f4', line:'#e7e1d7', mist:'#f3eee5' }
      }}
    }
  </script>
</head>
<body class="bg-paper text-ink font-sans antialiased min-h-screen flex flex-col">
<?php $cc = cart_count(); ?>
<header class="border-b border-line bg-white/90 backdrop-blur sticky top-0 z-30">
  <div class="max-w-6xl mx-auto px-5 h-16 flex items-center justify-between gap-3">
    <a href="<?= url('/index.php') ?>" class="font-serif text-2xl font-medium tracking-[0.2em] uppercase whitespace-nowrap">LABBOK</a>

    <!-- desktop nav -->
    <nav class="hidden md:flex items-center gap-5 text-[13px] uppercase tracking-wide">
      <a href="<?= url('/shop.php') ?>" class="hover:text-goldink">Shop</a>
      <a href="<?= url('/shop.php?cat=face-care') ?>" class="hover:text-goldink">Face Care</a>
      <a href="<?= url('/shop.php?cat=body-care') ?>" class="hover:text-goldink">Body Care</a>
      <a href="<?= url('/about.php') ?>" class="hover:text-goldink">La Maison</a>
      <a href="<?= url('/contact.php') ?>" class="hover:text-goldink">Contact</a>
      <a href="<?= url('/cart.php') ?>" class="hover:text-goldink">Cart<?php if ($cc): ?> <span class="inline-block min-w-[18px] text-center rounded-full bg-gold text-white text-xs px-1 lowercase"><?= $cc ?></span><?php endif; ?></a>
      <?php if (is_staff()): ?><a href="<?= url('/admin/index.php') ?>" class="hover:text-goldink">Admin</a><?php endif; ?>
      <?php if ($u): ?>
        <a href="<?= url('/account/index.php') ?>" class="hover:text-goldink">Account</a>
        <a href="<?= url('/auth/logout.php') ?>" class="px-3 py-1.5 rounded-full border border-line hover:border-gold">Sign out</a>
      <?php else: ?>
        <a href="<?= url('/auth/login.php') ?>" class="px-3 py-1.5 rounded-full border border-line hover:border-gold">Sign in</a>
      <?php endif; ?>
    </nav>

    <!-- mobile: cart + hamburger -->
    <div class="flex items-center gap-4 md:hidden">
      <a href="<?= url('/cart.php') ?>" class="relative text-[13px] uppercase tracking-wide">Cart<?php if ($cc): ?> <span class="absolute -top-2 -right-3 min-w-[18px] text-center rounded-full bg-gold text-white text-[10px] px-1"><?= $cc ?></span><?php endif; ?></a>
      <button id="navToggle" aria-label="Menu" class="w-9 h-9 flex flex-col justify-center items-center gap-[5px]">
        <span class="block w-5 h-px bg-ink"></span><span class="block w-5 h-px bg-ink"></span><span class="block w-5 h-px bg-ink"></span>
      </button>
    </div>
  </div>

  <!-- mobile menu panel -->
  <nav id="mobileNav" class="hidden md:hidden border-t border-line bg-white">
    <div class="px-5 py-3 flex flex-col text-sm uppercase tracking-wide">
      <a href="<?= url('/shop.php') ?>" class="py-2.5 border-b border-line/60">Shop</a>
      <a href="<?= url('/shop.php?cat=face-care') ?>" class="py-2.5 border-b border-line/60">Face Care</a>
      <a href="<?= url('/shop.php?cat=body-care') ?>" class="py-2.5 border-b border-line/60">Body Care</a>
      <a href="<?= url('/about.php') ?>" class="py-2.5 border-b border-line/60">La Maison</a>
      <a href="<?= url('/contact.php') ?>" class="py-2.5 border-b border-line/60">Contact</a>
      <?php if (is_staff()): ?><a href="<?= url('/admin/index.php') ?>" class="py-2.5 border-b border-line/60">Admin</a><?php endif; ?>
      <?php if ($u): ?>
        <a href="<?= url('/account/index.php') ?>" class="py-2.5 border-b border-line/60">Account</a>
        <a href="<?= url('/auth/logout.php') ?>" class="py-2.5">Sign out</a>
      <?php else: ?>
        <a href="<?= url('/auth/login.php') ?>" class="py-2.5">Sign in</a>
      <?php endif; ?>
    </div>
  </nav>
  <script>
    (function(){var b=document.getElementById('navToggle'),m=document.getElementById('mobileNav');
      if(b&&m)b.addEventListener('click',function(){m.classList.toggle('hidden');});})();
  </script>
</header>

<main class="flex-1 w-full">
<?php if ($flash): ?>
  <div class="max-w-6xl mx-auto px-5 mt-4">
    <div class="rounded-lg px-4 py-3 text-sm <?= $flash['type'] === 'err' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-green-50 text-green-800 border border-green-200' ?>">
      <?= h($flash['msg']) ?>
    </div>
  </div>
<?php endif; ?>
