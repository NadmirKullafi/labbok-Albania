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
        // Biologique-Recherche-style palette: navy on white with a blue accent.
        colors: { ink:'#16263d', gold:'#3a6ea5', goldink:'#28527e', paper:'#ffffff', line:'#e6e8ee', mist:'#f5f6f8' }
      }}
    }
  </script>
</head>
<body class="bg-paper text-ink font-sans antialiased min-h-screen flex flex-col">
<header class="border-b border-line bg-white/90 backdrop-blur sticky top-0 z-30">
  <div class="max-w-6xl mx-auto px-5 h-16 flex items-center justify-between">
    <a href="<?= url('/index.php') ?>" class="font-serif text-2xl font-medium tracking-[0.2em] uppercase">LABBOK</a>
    <nav class="flex items-center gap-5 text-[13px] uppercase tracking-wide">
      <a href="<?= url('/shop.php') ?>" class="hover:text-goldink">Shop</a>
      <a href="<?= url('/shop.php?cat=face-care') ?>" class="hover:text-goldink hidden md:inline">Face Care</a>
      <a href="<?= url('/shop.php?cat=body-care') ?>" class="hover:text-goldink hidden md:inline">Body Care</a>
      <a href="<?= url('/about.php') ?>" class="hover:text-goldink">La Maison</a>
      <a href="<?= url('/contact.php') ?>" class="hover:text-goldink">Contact</a>
      <a href="<?= url('/cart.php') ?>" class="hover:text-goldink">Cart<?php $cc = cart_count(); if ($cc): ?> <span class="inline-block min-w-[18px] text-center rounded-full bg-gold text-white text-xs px-1 lowercase"><?= $cc ?></span><?php endif; ?></a>
      <?php if (is_staff()): ?>
        <a href="<?= url('/admin/index.php') ?>" class="hover:text-goldink">Admin</a>
      <?php endif; ?>
      <?php if ($u): ?>
        <a href="<?= url('/account/index.php') ?>" class="hover:text-goldink"><?= h($u['full_name'] ?: $u['email']) ?></a>
        <a href="<?= url('/auth/logout.php') ?>" class="px-3 py-1.5 rounded-full border border-line hover:border-gold">Sign out</a>
      <?php else: ?>
        <a href="<?= url('/auth/login.php') ?>" class="px-3 py-1.5 rounded-full border border-line hover:border-gold">Sign in</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main class="flex-1 w-full">
<?php if ($flash): ?>
  <div class="max-w-6xl mx-auto px-5 mt-4">
    <div class="rounded-lg px-4 py-3 text-sm <?= $flash['type'] === 'err' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-green-50 text-green-800 border border-green-200' ?>">
      <?= h($flash['msg']) ?>
    </div>
  </div>
<?php endif; ?>
