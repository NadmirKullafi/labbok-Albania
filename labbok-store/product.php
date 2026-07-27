<?php
require __DIR__ . '/app.php';
require_csrf();

$id = $_GET['id'] ?? ($_POST['product_id'] ?? '');

if (($_POST['action'] ?? '') === 'add') {
    cart_add($id, (int) ($_POST['qty'] ?? 1));
    flash('U shtua në shportë.');
    redirect('/cart.php');
}

$stmt = db()->prepare(
    'SELECT p.*, c.name AS category
     FROM ' . tbl('products') . ' p LEFT JOIN ' . tbl('categories') . ' c ON c.id = p.category_id
     WHERE p.id = ? AND p.is_published = 1 LIMIT 1'
);
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) {
    http_response_code(404);
    $pageTitle = 'Nuk u gjet';
    require __DIR__ . '/partials/header.php';
    echo '<div class="max-w-[1400px] mx-auto px-6 py-20 text-center text-ink/60 text-[14px]">Produkti nuk u gjet.</div>';
    require __DIR__ . '/partials/footer.php';
    exit;
}

$imgStmt = db()->prepare('SELECT url FROM ' . tbl('product_images') . ' WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC');
$imgStmt->execute([$id]);
$images = array_map(fn($r) => $r['url'], $imgStmt->fetchAll());

$pageTitle = $p['name'];
require __DIR__ . '/partials/header.php';
?>

<!-- Breadcrumb -->
<div class="border-b border-line bg-white">
  <div class="max-w-[1400px] mx-auto px-6 py-3 text-[11px] text-ink/40 flex items-center gap-2 uppercase tracking-[0.08em]">
    <a href="<?= url('/index.php') ?>" class="hover:text-ink transition-colors">Ballina</a>
    <span>/</span>
    <a href="<?= url('/shop.php') ?>" class="hover:text-ink transition-colors">Dyqani</a>
    <?php if ($p['category']): ?>
      <span>/</span>
      <a href="<?= url('/shop.php?cat=' . urlencode(strtolower(str_replace(' ', '-', $p['category'])))) ?>" class="hover:text-ink transition-colors"><?= h($p['category']) ?></a>
    <?php endif; ?>
    <span>/</span>
    <span class="text-ink"><?= h($p['name']) ?></span>
  </div>
</div>

<!-- Product layout -->
<div class="max-w-[1400px] mx-auto px-6 py-12">
  <div class="grid md:grid-cols-[1fr_480px] gap-12 lg:gap-20">

    <!-- ── IMAGE GALLERY ── -->
    <div>
      <!-- Main image -->
      <div class="bg-mist overflow-hidden" style="aspect-ratio:1/1;">
        <?php if ($images): ?>
          <img id="mainImg" src="<?= h(img_url($images[0])) ?>" alt="<?= h($p['name']) ?>" class="w-full h-full object-cover transition-opacity duration-300">
        <?php endif; ?>
      </div>
      <!-- Thumbnails -->
      <?php if (count($images) > 1): ?>
        <div class="grid grid-cols-5 gap-1 mt-1">
          <?php foreach ($images as $i => $url): ?>
            <button type="button"
<?php /* Escaping order matters: json_encode FIRST to make a valid JS string literal, then
         h() to make its quotes attribute-safe (&quot;). The reverse — json_encode(h(...)) —
         emits json_encode's raw " delimiters inside onclick="...", terminating the attribute
         and killing the whole handler, which left this gallery dead on every multi-image
         product. h() before json_encode still prevents injection but breaks the JS. */ ?>
              onclick="var m=document.getElementById('mainImg');m.style.opacity='0';setTimeout(function(){m.src=<?= h(json_encode(img_url($url))) ?>;m.style.opacity='1';},150);document.querySelectorAll('.thumb-btn').forEach(function(b){b.classList.remove('ring-1','ring-ink')});this.classList.add('ring-1','ring-ink');"
              class="thumb-btn block aspect-square bg-mist overflow-hidden <?= $i === 0 ? 'ring-1 ring-ink' : '' ?>">
<?php /* Products carry up to 21 gallery images and the thumbnails point at the SAME
         full-size files the main viewer swaps in, so eager loading pulled the whole
         gallery on first paint — 8.4MB on the worst product. The first thumb is the
         image already shown above, so only it loads eagerly. */ ?>
              <img src="<?= h(img_url($url)) ?>" alt="" class="w-full h-full object-cover"
                   loading="<?= $i === 0 ? 'eager' : 'lazy' ?>" decoding="async">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- ── BUY BOX ── -->
    <div class="flex flex-col">
      <?php if ($p['category']): ?>
        <p class="text-[11px] uppercase tracking-[0.15em] text-ink/40 mb-3"><?= h($p['category']) ?></p>
      <?php endif; ?>

      <h1 class="font-sans font-normal text-[1.9rem] text-ink leading-snug mb-4"><?= h($p['name']) ?></h1>

      <!-- Price -->
      <div class="flex items-baseline gap-3 mb-4">
        <?php if ($p['is_on_offer'] && $p['old_price']): ?>
          <span class="text-[1.4rem] font-semibold text-sale"><?= money($p['price']) ?></span>
          <span class="text-[1.1rem] text-ink/40 line-through"><?= money($p['old_price']) ?></span>
        <?php else: ?>
          <span class="text-[1.4rem] font-medium text-ink"><?= money($p['price']) ?></span>
        <?php endif; ?>
      </div>

      <?php if ($p['size']): ?>
        <p class="text-[13px] text-ink/50 mb-5"><?= h($p['size']) ?></p>
      <?php endif; ?>

      <!-- Stock status -->
      <p class="text-[12px] mb-5 <?= $p['stock_qty'] > 0 ? 'text-green-700' : 'text-sale' ?>">
        <?= $p['stock_qty'] > 0 ? '✓ Në stok' : '✗ Aktualisht i padisponueshëm' ?>
      </p>

      <!-- Add to cart form -->
      <form method="post" class="flex gap-2 mb-2">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?= h($p['id']) ?>">
        <div class="flex border border-line">
          <button type="button" onclick="var i=this.nextElementSibling;i.value=Math.max(1,+i.value-1)" class="w-10 text-ink/60 hover:text-ink text-lg">−</button>
          <input name="qty" type="number" min="1" value="1" class="w-12 text-center text-[14px] text-ink border-0 focus:outline-none">
          <button type="button" onclick="var i=this.previousElementSibling;i.value=+i.value+1" class="w-10 text-ink/60 hover:text-ink text-lg">+</button>
        </div>
        <button class="flex-1 py-3.5 text-[12px] uppercase tracking-[0.12em] font-semibold transition-colors <?= $p['stock_qty'] <= 0 ? 'bg-mist text-ink/30 cursor-default border border-line' : 'bg-ink text-white hover:bg-ink/80' ?>"
          <?= $p['stock_qty'] <= 0 ? 'disabled' : '' ?>>
          <?= $p['stock_qty'] <= 0 ? 'Shitur' : 'Shto në shportë' ?>
        </button>
      </form>

      <!-- Description -->
      <?php if ($p['description']): ?>
        <div class="border-t border-line mt-8 pt-8">
          <?php
            $descFmt = trim(preg_replace('/\s*\x{2714}\x{FE0F}?\s*/u', "\n✔ ", $p['description']));
          ?>
          <div class="text-[14px] text-ink/75 leading-relaxed whitespace-pre-line"><?= h($descFmt) ?></div>
        </div>
      <?php endif; ?>

      <!-- Ingredients accordion -->
      <?php if ($p['ingredients']): ?>
        <details class="border-t border-line mt-6 group">
          <summary class="flex items-center justify-between py-4 cursor-pointer select-none text-[12px] uppercase tracking-[0.1em] font-semibold text-ink list-none">
            <span>Përbërësit</span>
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 transition-transform group-open:rotate-180">
              <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
            </svg>
          </summary>
          <div class="pb-5 text-[13px] text-ink/60 leading-relaxed"><?= h($p['ingredients']) ?></div>
        </details>
      <?php endif; ?>

      <!-- Trust badges -->
      <div class="border-t border-line mt-6 pt-6 grid grid-cols-3 gap-4 text-center">
        <div class="text-[10px] uppercase tracking-[0.08em] text-ink/50 leading-snug">
          <div class="text-[18px] mb-1">🌿</div>Formulë Organike
        </div>
        <div class="text-[10px] uppercase tracking-[0.08em] text-ink/50 leading-snug">
          <div class="text-[18px] mb-1">🐇</div>Pa Mizori
        </div>
        <div class="text-[10px] uppercase tracking-[0.08em] text-ink/50 leading-snug">
          <div class="text-[18px] mb-1">📦</div>Paketim Pa Mbetje
        </div>
      </div>
    </div>

  </div>
</div>

<?php require __DIR__ . '/partials/footer.php';
