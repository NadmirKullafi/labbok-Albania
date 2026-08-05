<?php
require __DIR__ . '/app.php';
require_csrf();

if (($_POST['action'] ?? '') === 'add') {
    cart_add($_POST['product_id'] ?? '', (int) ($_POST['qty'] ?? 1));
    flash('Added to cart.');
    $refPath = '/shop.php';
    if (!empty($_SERVER['HTTP_REFERER'])) {
        $parts = parse_url($_SERVER['HTTP_REFERER']);
        $p = ($parts['path'] ?? '/shop.php') . (isset($parts['query']) ? '?' . $parts['query'] : '');
        if (BASE_URL !== '' && str_starts_with($p, BASE_URL)) {
            $p = substr($p, strlen(BASE_URL));
        }
        if ($p !== '') { $refPath = $p; }
    }
    redirect($refPath);
}

$cats = db()->query(
    'SELECT c.id, c.name, c.slug,
            (SELECT COUNT(*) FROM ' . tbl('products') . ' p WHERE p.category_id = c.id AND p.is_published = 1) AS n
     FROM ' . tbl('categories') . ' c WHERE c.is_active = 1 ORDER BY c.sort_order, c.name'
)->fetchAll();
$totalCount = (int) db()->query('SELECT COUNT(*) FROM ' . tbl('products') . ' WHERE is_published = 1')->fetchColumn();
$catSlug = $_GET['cat'] ?? '';
$q = trim((string) ($_GET['q'] ?? ''));

/* Nese kerkimi eshte pikerisht nje emer kategorie (p.sh. "face", "eye", "sun"),
   ridrejto direkt tek ajo kategori ne vend te faqes se "Rezultate per X". Krahasimi
   eshte case-insensitive dhe ben edhe perputhje te pjesshme te fjales se pare
   (p.sh. "face" -> "Face Care"). */
if ($q !== '' && !$catSlug) {
    $ql = mb_strtolower($q);
    foreach ($cats as $c) {
        $cn = mb_strtolower($c['name']);
        if ($cn === $ql || str_starts_with($cn, $ql . ' ') || str_contains($cn, ' ' . $ql)) {
            redirect('/shop.php?cat=' . urlencode($c['slug']));
        }
    }
}
$seasonKey = $_GET['season'] ?? '';
$seasonMap = season_category_map();
$seasonMeta = season_meta();
$seasonSlugs = $seasonMap[$seasonKey] ?? [];

$concernSlug = $_GET['concern'] ?? '';
$activeConcern = null;
$concernMissing = false;
if ($concernSlug !== '') {
    $cs = db()->prepare('SELECT id, name, slug FROM ' . tbl('concerns') . ' WHERE slug = ? AND is_active = 1 LIMIT 1');
    $cs->execute([$concernSlug]);
    $activeConcern = $cs->fetch() ?: null;
    /* A concern that is unknown OR deactivated must not fall through to the unfiltered
       catalogue. It used to: the JOIN was simply skipped, so ?concern=mbushje returned all
       58 products and read as "the filter does nothing" — which is exactly what a stale
       homepage does after a concern is hidden, because its tile is still in the cached page. */
    $concernMissing = ($activeConcern === null);
}

// Collection filters (mutually exclusive; first matching wins).
$flags = [
    'offer'     => ['col' => 'p.is_on_offer',  'label' => 'Oferta'],
    'bundle'    => ['col' => 'p.is_bundle',     'label' => 'Set & Bundle'],
    'exclusive' => ['col' => 'p.is_exclusive',  'label' => 'Online Exclusive'],
    'new'       => ['col' => 'p.is_new',        'label' => 'Të reja'],
];
$activeFlag = '';
foreach ($flags as $fk => $fm) { if (!empty($_GET[$fk])) { $activeFlag = $fk; break; } }

$sql = 'SELECT p.id, p.name, p.price, p.old_price, p.is_on_offer, p.stock_qty,
               (SELECT url FROM ' . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img
        FROM ' . tbl('products') . ' p
        LEFT JOIN ' . tbl('categories') . ' c ON c.id = p.category_id';
if ($activeConcern) {
    $sql .= ' JOIN ' . tbl('product_concerns') . ' pc ON pc.product_id = p.id AND pc.concern_id = ?';
}
$sql .= ' WHERE p.is_published = 1';
$params = [];
if ($activeConcern) { $params[] = $activeConcern['id']; }
if ($catSlug !== '') { $sql .= ' AND c.slug = ?'; $params[] = $catSlug; }
if ($seasonSlugs) {
    $in = implode(',', array_fill(0, count($seasonSlugs), '?'));
    $sql .= " AND c.slug IN ($in)";
    array_push($params, ...$seasonSlugs);
}
if ($q !== '') {
    /* Kërko në 4 fusha, jo vetëm në emër + përshkrim: përbërësit që përdoruesi
       shkruan pas komente (p.sh. "vitamin c") gjenden në kolonën `ingredients`, dhe
       kategoritë (p.sh. "sy", "buzë") lidhen përmes JOIN-it që tashmë ekziston. */
    $sql .= ' AND (p.name LIKE ? OR p.description LIKE ? OR p.ingredients LIKE ? OR c.name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($activeFlag) { $sql .= ' AND ' . $flags[$activeFlag]['col'] . ' = 1'; }
// "New" reads best newest-first; everything else stays alphabetical.
$sql .= $activeFlag === 'new' ? ' ORDER BY p.created_at DESC, p.name' : ' ORDER BY p.name';
if ($concernMissing) {
    // Nothing matches a concern that does not exist; showing the whole shop would lie.
    $products = [];
} else {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
}
$wish = wishlist_items();

$activeName = 'Të gjitha produktet';
foreach ($cats as $c) { if ($c['slug'] === $catSlug) { $activeName = $c['name']; break; } }
// Genitive, not the plain label: "Koleksioni i Verës", never "Koleksioni i Verë".
if ($seasonSlugs && isset($seasonMeta[$seasonKey])) { $activeName = 'Koleksioni i ' . ($seasonMeta[$seasonKey]['gen'] ?? $seasonMeta[$seasonKey]['label']); }
if ($activeFlag) { $activeName = $flags[$activeFlag]['label']; }
if ($activeConcern) { $activeName = $activeConcern['name']; }
if ($concernMissing) { $activeName = 'Shqetësim i panjohur'; }
if ($q !== '') { $activeName = 'Rezultate për “' . $q . '”'; }

/* Every category/collection link must carry the active concern. They used to be plain
   `shop.php?cat=…`, so arriving from a "Bli sipas shqetësimit" tile and then touching any
   sidebar filter silently dropped `?concern=` and returned the whole catalogue — the filter
   looked broken even though the query was right. The concern is cleared via its own chip
   next to the heading, not by these links. */
$shopLink = function (array $params = []) use ($activeConcern) {
    if ($activeConcern) { $params['concern'] = $activeConcern['slug']; }
    return url('/shop.php' . ($params ? '?' . http_build_query($params) : ''));
};

$pageTitle = 'Dyqani';
require __DIR__ . '/partials/header.php';
?>

<!-- Page header bar -->
<div class="border-b border-line bg-white">
  <div class="max-w-[1400px] mx-auto px-6 py-8 flex flex-col sm:flex-row sm:items-end justify-between gap-6">
    <div>
      <p class="text-[11px] uppercase tracking-[0.15em] text-ink/40 mb-1">
        <?= $seasonSlugs ? 'Koleksion sezonal' : ($catSlug ? 'Koleksion' : 'Dyqani') ?>
      </p>
      <h1 class="font-sans font-normal text-[2rem] text-ink leading-none"><?= h($activeName) ?></h1>
      <?php if ($concernMissing): ?>
        <p class="mt-3 text-[13px] text-ink/60">
          Ky shqetësim nuk është i disponueshëm.
          <a href="<?= url('/shop.php') ?>" class="underline hover:text-ink">Shiko të gjitha produktet</a>
        </p>
      <?php endif; ?>
      <?php if ($activeConcern): ?>
        <?php /* The concern survives every sidebar link, so it needs its own way out. */ ?>
        <a href="<?= url('/shop.php') ?>"
           class="inline-flex items-center gap-2 mt-3 border border-line px-3 py-1.5 text-[11px] uppercase tracking-[0.1em] text-ink/70 hover:text-ink hover:border-ink transition-colors">
          Shqetësimi: <?= h($activeConcern['name']) ?>
          <span aria-hidden="true">&times;</span>
          <span class="sr-only">Hiq filtrin</span>
        </a>
      <?php endif; ?>
    </div>
    <form method="get" class="relative w-full sm:w-72">
      <input type="text" name="q" value="<?= h($q) ?>" placeholder="Kërko produkte…"
        class="w-full border border-line px-4 py-2.5 pr-10 text-[13px] text-ink focus:outline-none focus:border-ink transition-colors bg-white">
      <button aria-label="Kërko" class="absolute right-0 top-0 h-full w-10 flex items-center justify-center text-ink/50 hover:text-ink transition-colors">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
          <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
        </svg>
      </button>
    </form>
    <span class="text-[12px] text-ink/40 whitespace-nowrap"><?= count($products) ?> produkt<?= count($products) === 1 ? '' : 'e' ?></span>
  </div>
</div>

<!-- Mobile filter bar -->
<div class="md:hidden border-b border-line bg-white">
  <div class="-mx-0 px-6 py-3 overflow-x-auto">
    <div class="flex gap-2 w-max">
      <a href="<?= $shopLink() ?>" class="px-4 py-1.5 text-[11px] uppercase tracking-[0.08em] font-semibold whitespace-nowrap border <?= ($catSlug === '' && !$seasonSlugs) ? 'bg-ink text-white border-ink' : 'border-line text-ink/60' ?>">
        Të gjitha
      </a>
      <?php foreach ($cats as $c): if (!$c['n']) continue; ?>
        <a href="<?= $shopLink(['cat' => $c['slug']]) ?>" class="px-4 py-1.5 text-[11px] uppercase tracking-[0.08em] font-semibold whitespace-nowrap border <?= $catSlug === $c['slug'] ? 'bg-ink text-white border-ink' : 'border-line text-ink/60' ?>">
          <?= h($c['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="max-w-[1400px] mx-auto px-6 py-10">
  <div class="md:grid md:grid-cols-[200px_1fr] md:gap-12">

    <!-- Desktop sidebar -->
    <aside class="hidden md:block">
      <div class="sticky top-24">
        <h2 class="text-[11px] uppercase tracking-[0.12em] font-semibold text-ink/40 mb-4">Filtro</h2>
        <nav class="flex flex-col">
          <a href="<?= $shopLink() ?>" class="flex items-center justify-between py-3 border-b border-line text-[13px] <?= ($catSlug === '' && !$seasonSlugs) ? 'text-ink font-semibold' : 'text-ink/55 hover:text-ink' ?> transition-colors">
            <span>Të gjitha produktet</span><span class="text-[11px] text-ink/30"><?= $totalCount ?></span>
          </a>
          <?php foreach ($cats as $c): if (!$c['n']) continue; ?>
            <a href="<?= $shopLink(['cat' => $c['slug']]) ?>" class="flex items-center justify-between py-3 border-b border-line text-[13px] <?= $catSlug === $c['slug'] ? 'text-ink font-semibold' : 'text-ink/55 hover:text-ink' ?> transition-colors">
              <span><?= h($c['name']) ?></span><span class="text-[11px] text-ink/30"><?= (int) $c['n'] ?></span>
            </a>
          <?php endforeach; ?>
        </nav>

        <h2 class="text-[11px] uppercase tracking-[0.12em] font-semibold text-ink/40 mt-8 mb-4">Koleksione</h2>
        <nav class="flex flex-col">
          <?php foreach ($flags as $fk => $fm): ?>
            <a href="<?= $shopLink([$fk => 1]) ?>" class="flex items-center justify-between py-3 border-b border-line text-[13px] <?= $activeFlag === $fk ? 'text-ink font-semibold' : 'text-ink/55 hover:text-ink' ?> transition-colors">
              <span><?= h($fm['label']) ?></span>
              <?php if ($fk === 'exclusive'): ?><span class="text-[10px] text-gold">★</span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>
    </aside>

    <!-- Product grid -->
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-x-1 gap-y-10">
      <?php foreach ($products as $p): $saved = in_array($p['id'], $wish, true); ?>
        <article class="product-card group">
          <div class="relative bg-mist overflow-hidden" style="aspect-ratio:4/5;">
            <?php /* Zemra e wishlist lart-DJATHTAS mbi foton, me e vogel. */ ?>
            <form method="post" action="<?= url('/wishlist.php') ?>" class="absolute top-2 right-2 z-20">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="product_id" value="<?= h($p['id']) ?>">
              <input type="hidden" name="back" value="<?= h($_SERVER['REQUEST_URI'] ?? '/shop.php') ?>">
              <button aria-label="Të preferuarat" title="<?= $saved ? 'Hiq nga të preferuarat' : 'Shto te të preferuarat' ?>"
                      class="w-7 h-7 flex items-center justify-center rounded-full bg-white/90 hover:bg-white shadow-sm backdrop-blur transition-colors <?= $saved ? 'text-sale' : 'text-ink/60 hover:text-sale' ?>">
                <?php if ($saved): ?>
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-3.5 h-3.5"><path fill-rule="evenodd" d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" clip-rule="evenodd"/></svg>
                <?php else: ?>
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3.5 h-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                <?php endif; ?>
              </button>
            </form>
            <a href="<?= url('/product.php?id=' . urlencode($p['id'])) ?>" class="block h-full">
              <?php if ($p['img']): ?>
                <img src="<?= h(img_url($p['img'])) ?>" alt="<?= h($p['name']) ?>" class="w-full h-full object-cover">
              <?php endif; ?>
            </a>
          </div>
          <div class="pt-4">
            <div class="min-h-[40px]">
              <h3 class="text-[14px] font-medium text-ink leading-snug">
                <a href="<?= url('/product.php?id=' . urlencode($p['id'])) ?>" class="hover:opacity-60 transition-opacity"><?= h($p['name']) ?></a>
              </h3>
            </div>
            <p class="text-[13px] mt-1 text-ink/70">
              <?php if ($p['is_on_offer'] && $p['old_price']): ?>
                <span class="text-sale font-medium"><?= money($p['price']) ?></span>
                <span class="line-through ml-2 text-ink/40"><?= money($p['old_price']) ?></span>
              <?php else: ?>
                <span><?= money($p['price']) ?></span>
              <?php endif; ?>
            </p>
            <form method="post" class="mt-3">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="product_id" value="<?= h($p['id']) ?>">
              <button class="w-full py-2.5 border text-[11px] uppercase tracking-[0.1em] font-semibold transition-colors <?= $p['stock_qty'] <= 0 ? 'border-line text-ink/30 cursor-default' : 'border-ink text-ink hover:bg-ink hover:text-white' ?>"
                <?= $p['stock_qty'] <= 0 ? 'disabled' : '' ?>>
                <?= $p['stock_qty'] <= 0 ? 'Shitur' : 'Shto në shportë' ?>
              </button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
      <?php if (!$products): ?>
        <p class="text-ink/50 col-span-full py-16 text-center text-[14px]">Asnjë produkt nuk u gjet.</p>
      <?php endif; ?>
    </div>

  </div>
</div>

<?php require __DIR__ . '/partials/footer.php';
