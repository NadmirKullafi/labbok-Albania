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
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <script>
    tailwind.config = {
      theme: { extend: {
        fontFamily: { serif: ['"Cormorant Garamond"','serif'], sans: ['Inter','sans-serif'] },
        colors: { ink:'#262421', gold:'#b89a68', goldink:'#8a6d3f', paper:'#faf8f4', line:'#e7e1d7' }
      }}
    }
  </script>
</head>
<body class="bg-paper text-ink font-sans antialiased min-h-screen flex flex-col">
<header class="border-b border-line bg-white/70 backdrop-blur sticky top-0 z-30">
  <div class="max-w-6xl mx-auto px-5 h-16 flex items-center justify-between">
    <a href="<?= url('/index.php') ?>" class="font-serif text-2xl tracking-wide">LABBOK</a>
    <nav class="flex items-center gap-5 text-sm">
      <a href="<?= url('/index.php') ?>" class="hover:text-goldink">Home</a>
      <a href="<?= url('/shop.php') ?>" class="hover:text-goldink">Shop</a>
      <a href="<?= url('/about.php') ?>" class="hover:text-goldink">About</a>
      <a href="<?= url('/contact.php') ?>" class="hover:text-goldink">Contact</a>
      <a href="<?= url('/cart.php') ?>" class="hover:text-goldink">Cart<?php $cc = cart_count(); if ($cc): ?> <span class="inline-block min-w-[18px] text-center rounded-full bg-ink text-paper text-xs px-1"><?= $cc ?></span><?php endif; ?></a>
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
