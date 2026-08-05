<?php
require __DIR__ . '/../app.php';
require_role(['sales', 'admin', 'superadmin']);
require_csrf();

$id = $_GET['id'] ?? ($_POST['id'] ?? '');
$isNew = ($id === '');
$canFull = can_manage_catalog(); // admin/superadmin: all fields. sales: pricing/stock only.

if ($isNew && !$canFull) { http_response_code(403); die('Only admins can create products.'); }

// Load existing
$product = null;
if (!$isNew) {
    $s = db()->prepare('SELECT * FROM ' . tbl('products') . ' WHERE id = ? LIMIT 1');
    $s->execute([$id]);
    $product = $s->fetch();
    if (!$product) { http_response_code(404); die('Product not found.'); }
}

$categories = db()->query('SELECT id, name FROM ' . tbl('categories') . ' ORDER BY name')->fetchAll();

$allConcerns = db()->query('SELECT id, name FROM ' . tbl('concerns') . ' WHERE is_active = 1 ORDER BY sort_order')->fetchAll();
$productConcernIds = [];
if (!$isNew) {
    $pcStmt = db()->prepare('SELECT concern_id FROM ' . tbl('product_concerns') . ' WHERE product_id = ?');
    $pcStmt->execute([$id]);
    $productConcernIds = $pcStmt->fetchAll(PDO::FETCH_COLUMN);
}
$error = null;

// ── Image management (existing product; catalog managers only) ───────────
// Handled as discrete POST actions so uploads/removals don't require saving
// the whole product form. Each redirects back to the editor.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isNew && can_manage_catalog()
    && in_array($_POST['action'] ?? '', ['upload_images', 'delete_image', 'set_primary', 'move_image'], true)) {

    $act = $_POST['action'];
    $dir = __DIR__ . '/../assets/products/';
    $imgTbl = tbl('product_images');

    $hasPrimary = function () use ($imgTbl, $id): bool {
        $s = db()->prepare("SELECT 1 FROM $imgTbl WHERE product_id = ? AND is_primary = 1 LIMIT 1");
        $s->execute([$id]);
        return (bool) $s->fetchColumn();
    };

    if ($act === 'upload_images' && !empty($_FILES['images']['name'][0])) {
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $nextStmt = db()->prepare("SELECT COALESCE(MAX(sort_order), -1) + 1 FROM $imgTbl WHERE product_id = ?");
        $ins = db()->prepare("INSERT INTO $imgTbl (id, product_id, url, alt, is_primary, sort_order) VALUES (?,?,?,?,?,?)");
        $added = 0; $skipped = 0;
        foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {
            if (($_FILES['images']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { continue; }
            if (($_FILES['images']['size'][$i] ?? 0) > 8 * 1024 * 1024) { $skipped++; continue; } // 8MB cap
            $mime = $finfo->file($tmp);
            if (!isset($allowed[$mime])) { $skipped++; continue; }
            $fname = $product['slug'] . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
            if (!move_uploaded_file($tmp, $dir . $fname)) { $skipped++; continue; }
            $nextStmt->execute([$id]); $sort = (int) $nextStmt->fetchColumn();
            $primary = $hasPrimary() ? 0 : 1;
            $ins->execute([uuid(), $id, 'assets/products/' . $fname, $product['name'], $primary, $sort]);
            $added++;
        }
        audit_log('update', 'product', $id, ['images_added' => ['old' => null, 'new' => $added]]);
        flash($added . ' image(s) uploaded.' . ($skipped ? " {$skipped} skipped (type/size)." : ''), $skipped ? 'err' : 'ok');

    } elseif ($act === 'delete_image') {
        $imgId = $_POST['image_id'] ?? '';
        $row = db()->prepare("SELECT url, is_primary FROM $imgTbl WHERE id = ? AND product_id = ? LIMIT 1");
        $row->execute([$imgId, $id]);
        if ($r = $row->fetch()) {
            db()->prepare("DELETE FROM $imgTbl WHERE id = ?")->execute([$imgId]);
            // Remove the underlying file only if it's a local upload no longer referenced.
            $url = $r['url'];
            if (!preg_match('#^https?://#i', $url)) {
                $still = db()->prepare("SELECT 1 FROM $imgTbl WHERE url = ? LIMIT 1");
                $still->execute([$url]);
                $abs = realpath(__DIR__ . '/../' . $url);
                if (!$still->fetchColumn() && $abs && str_starts_with($abs, realpath($dir))) { @unlink($abs); }
            }
            // If we removed the primary, promote the next image.
            if ($r['is_primary']) {
                $promote = db()->prepare("SELECT id FROM $imgTbl WHERE product_id = ? ORDER BY sort_order LIMIT 1");
                $promote->execute([$id]);
                if ($pid = $promote->fetchColumn()) {
                    db()->prepare("UPDATE $imgTbl SET is_primary = 1 WHERE id = ?")->execute([$pid]);
                }
            }
            audit_log('update', 'product', $id, ['image_removed' => ['old' => $url, 'new' => null]]);
            flash('Image removed.');
        }

    } elseif ($act === 'set_primary') {
        $imgId = $_POST['image_id'] ?? '';
        $chk = db()->prepare("SELECT 1 FROM $imgTbl WHERE id = ? AND product_id = ?");
        $chk->execute([$imgId, $id]);
        if ($chk->fetchColumn()) {
            db()->prepare("UPDATE $imgTbl SET is_primary = 0 WHERE product_id = ?")->execute([$id]);
            db()->prepare("UPDATE $imgTbl SET is_primary = 1 WHERE id = ?")->execute([$imgId]);
            flash('Primary image updated.');
        }

    } elseif ($act === 'move_image') {
        // Swap sort_order with the adjacent image in the requested direction.
        $imgId = $_POST['image_id'] ?? '';
        $dirn  = $_POST['dir'] === 'up' ? 'up' : 'down';
        $cur = db()->prepare("SELECT id, sort_order FROM $imgTbl WHERE id = ? AND product_id = ?");
        $cur->execute([$imgId, $id]);
        if ($c = $cur->fetch()) {
            $cmp = $dirn === 'up' ? '<' : '>';
            $ord = $dirn === 'up' ? 'DESC' : 'ASC';
            $adj = db()->prepare("SELECT id, sort_order FROM $imgTbl WHERE product_id = ? AND sort_order $cmp ? ORDER BY sort_order $ord LIMIT 1");
            $adj->execute([$id, $c['sort_order']]);
            if ($a = $adj->fetch()) {
                db()->prepare("UPDATE $imgTbl SET sort_order = ? WHERE id = ?")->execute([$a['sort_order'], $c['id']]);
                db()->prepare("UPDATE $imgTbl SET sort_order = ? WHERE id = ?")->execute([$c['sort_order'], $a['id']]);
            }
        }
    }
    redirect('/admin/product-edit.php?id=' . urlencode($id));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Pricing/stock fields — everyone (tracked). Clamped to >= 0: negative
    // price/stock has no valid meaning and would otherwise flow straight
    // through to the storefront (e.g. money() rendering "-€100.00").
    $price       = max(0, (float) ($_POST['price'] ?? 0));
    $oldPrice    = $_POST['old_price'] !== '' ? max(0, (float) $_POST['old_price']) : null;
    $isOnOffer   = isset($_POST['is_on_offer']) ? 1 : 0;
    $offerLabel  = trim($_POST['offer_label'] ?? '') ?: null;
    $stockQty    = max(0, (int) ($_POST['stock_qty'] ?? 0));
    $isBundle    = isset($_POST['is_bundle']) ? 1 : 0;
    $isExclusive = isset($_POST['is_exclusive']) ? 1 : 0;
    $isNewFlag   = isset($_POST['is_new']) ? 1 : 0;

    if ($isNew) {
        // admin-only path; all fields present
        $name = trim($_POST['name'] ?? '');
        if ($name === '') { $error = 'Name is required.'; }
        if (!$error) {
            $newId = uuid();
            $slug  = slugify($_POST['slug'] ?? '') ?: slugify($name);
            db()->prepare(
                'INSERT INTO ' . tbl('products') .
                ' (id,category_id,name,slug,description,benefits_for_skin,how_to_use,ingredients,size,price,old_price,is_on_offer,offer_label,is_bundle,is_exclusive,is_new,stock_qty,is_published)' .
                ' VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $newId,
                $_POST['category_id'] ?: null,
                $name, $slug,
                trim($_POST['description'] ?? '') ?: null,
                trim($_POST['benefits_for_skin'] ?? '') ?: null,
                trim($_POST['how_to_use'] ?? '') ?: null,
                trim($_POST['ingredients'] ?? '') ?: null,
                trim($_POST['size'] ?? '') ?: null,
                $price, $oldPrice, $isOnOffer, $offerLabel, $isBundle, $isExclusive, $isNewFlag, $stockQty,
                isset($_POST['is_published']) ? 1 : 0,
            ]);
            // primary image (optional)
            if (!empty($_POST['image_url'])) {
                db()->prepare('INSERT INTO ' . tbl('product_images') . ' (id,product_id,url,alt,is_primary) VALUES (?,?,?,?,1)')
                    ->execute([uuid(), $newId, trim($_POST['image_url']), $name]);
            }
            if ($canFull && !empty($_POST['concern_ids'])) {
                $insC = db()->prepare('INSERT IGNORE INTO ' . tbl('product_concerns') . ' (product_id, concern_id) VALUES (?, ?)');
                foreach ((array) $_POST['concern_ids'] as $cid) {
                    $insC->execute([$newId, $cid]);
                }
            }
            audit_log('insert', 'product', $newId, ['name' => ['old' => null, 'new' => $name]]);
            flash('Product created.');
            redirect('/admin/products.php');
        }
    } else {
        // Update. Build the new field set according to permission.
        $new = [
            'price' => $price, 'old_price' => $oldPrice, 'is_on_offer' => $isOnOffer,
            'offer_label' => $offerLabel, 'stock_qty' => $stockQty,
        ];
        $cols = ['price', 'old_price', 'is_on_offer', 'offer_label', 'stock_qty'];

        if ($canFull) {
            $new += [
                'name'              => trim($_POST['name'] ?? $product['name']),
                'slug'              => slugify($_POST['slug'] ?? '') ?: $product['slug'],
                'description'       => trim($_POST['description'] ?? '') ?: null,
                'benefits_for_skin' => trim($_POST['benefits_for_skin'] ?? '') ?: null,
                'how_to_use'        => trim($_POST['how_to_use'] ?? '') ?: null,
                'ingredients'       => trim($_POST['ingredients'] ?? '') ?: null,
                'size'              => trim($_POST['size'] ?? '') ?: null,
                'category_id'       => $_POST['category_id'] ?: null,
                'is_published'      => isset($_POST['is_published']) ? 1 : 0,
                'is_bundle'         => $isBundle, 'is_exclusive' => $isExclusive, 'is_new' => $isNewFlag,
            ];
            $cols = array_merge($cols, ['name', 'slug', 'description', 'benefits_for_skin', 'how_to_use', 'ingredients', 'size', 'category_id', 'is_published', 'is_bundle', 'is_exclusive', 'is_new']);
        }

        $set = implode(', ', array_map(fn($c) => "$c = ?", $cols));
        $vals = array_map(fn($c) => $new[$c], $cols);
        $vals[] = $id;
        db()->prepare('UPDATE ' . tbl('products') . " SET $set WHERE id = ?")->execute($vals);

        // primary image (admins only)
        if ($canFull && isset($_POST['image_url'])) {
            $url = trim($_POST['image_url']);
            $existing = db()->prepare('SELECT id FROM ' . tbl('product_images') . ' WHERE product_id = ? AND is_primary = 1 LIMIT 1');
            $existing->execute([$id]);
            $imgId = $existing->fetchColumn();
            if ($url !== '' && $imgId) {
                db()->prepare('UPDATE ' . tbl('product_images') . ' SET url = ? WHERE id = ?')->execute([$url, $imgId]);
            } elseif ($url !== '') {
                db()->prepare('INSERT INTO ' . tbl('product_images') . ' (id,product_id,url,alt,is_primary) VALUES (?,?,?,?,1)')
                    ->execute([uuid(), $id, $url, $new['name'] ?? $product['name']]);
            }
        }

        if ($canFull) {
            $before = $productConcernIds;
            $after = array_values(array_map('strval', (array) ($_POST['concern_ids'] ?? [])));
            sort($before); sort($after);
            if ($before !== $after) {
                db()->prepare('DELETE FROM ' . tbl('product_concerns') . ' WHERE product_id = ?')->execute([$id]);
                $insC = db()->prepare('INSERT IGNORE INTO ' . tbl('product_concerns') . ' (product_id, concern_id) VALUES (?, ?)');
                foreach ($after as $cid) { $insC->execute([$id, $cid]); }
                audit_log('update', 'product', $id, ['concern_ids' => ['old' => $before, 'new' => $after]]);
            }
        }

        $changes = diff_changes($product, $new, $cols);
        if ($changes) audit_log('update', 'product', $id, $changes);
        flash('Product updated.');
        redirect('/admin/products.php');
    }
}

// current primary image + full gallery for the form
$imgUrl = '';
$images = [];
if (!$isNew) {
    $gi = db()->prepare('SELECT id, url, alt, is_primary, sort_order FROM ' . tbl('product_images') . ' WHERE product_id = ? ORDER BY is_primary DESC, sort_order');
    $gi->execute([$id]);
    $images = $gi->fetchAll();
    foreach ($images as $im) { if ($im['is_primary']) { $imgUrl = $im['url']; break; } }
}
$v = fn(string $k, $d = '') => h($product[$k] ?? $d);

$pageTitle = $isNew ? 'New product' : 'Edit product';
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="max-w-2xl mx-auto px-5 py-8">
  <h1 class="font-serif text-3xl mb-6"><?= $isNew ? 'New product' : 'Edit: ' . $v('name') ?></h1>
  <?php if ($error): ?>
    <div class="rounded-lg px-4 py-3 text-sm bg-red-50 text-red-800 border border-red-200 mb-4"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="post" class="space-y-4 bg-white border border-line rounded-2xl p-6">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= h($id) ?>">

    <?php $disabled = $canFull ? '' : 'disabled'; ?>
    <div>
      <label class="block text-sm mb-1">Name</label>
      <input name="name" value="<?= $v('name') ?>" <?= $disabled ?> class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none disabled:bg-paper disabled:text-ink/50">
    </div>
    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block text-sm mb-1">Category</label>
        <select name="category_id" <?= $disabled ?> class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none disabled:bg-paper disabled:text-ink/50">
          <option value="">—</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= h($c['id']) ?>" <?= ($product['category_id'] ?? '') === $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-sm mb-1">Size</label>
        <input name="size" value="<?= $v('size') ?>" <?= $disabled ?> class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none disabled:bg-paper disabled:text-ink/50">
      </div>
    </div>
    <?php if ($canFull): ?>
    <div>
      <label class="block text-sm mb-1">Skin concerns</label>
      <div class="grid grid-cols-2 gap-2">
        <?php foreach ($allConcerns as $con): ?>
          <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="concern_ids[]" value="<?= h($con['id']) ?>" <?= in_array($con['id'], $productConcernIds, true) ? 'checked' : '' ?>>
            <?= h($con['name']) ?>
          </label>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
    <div>
      <label class="block text-sm mb-1">Description <span class="text-ink/40 text-xs">— përshkrimi kryesor + 3 bullets me ✔ ose ✓ për "3 gjërat që bën produkti"</span></label>
      <textarea name="description" rows="4" <?= $disabled ?> class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none disabled:bg-paper disabled:text-ink/50"><?= $v('description') ?></textarea>
    </div>
    <div>
      <label class="block text-sm mb-1">Çfarë i bën lëkurës <span class="text-ink/40 text-xs">— accordion opsional</span></label>
      <textarea name="benefits_for_skin" rows="3" <?= $disabled ?> class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none disabled:bg-paper disabled:text-ink/50"><?= $v('benefits_for_skin') ?></textarea>
    </div>
    <div>
      <label class="block text-sm mb-1">Mënyra e aplikimit <span class="text-ink/40 text-xs">— accordion opsional</span></label>
      <textarea name="how_to_use" rows="3" <?= $disabled ?> class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none disabled:bg-paper disabled:text-ink/50"><?= $v('how_to_use') ?></textarea>
    </div>
    <div>
      <label class="block text-sm mb-1">Ingredients</label>
      <textarea name="ingredients" rows="2" <?= $disabled ?> class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none disabled:bg-paper disabled:text-ink/50"><?= $v('ingredients') ?></textarea>
    </div>
    <?php if ($isNew): ?>
    <div>
      <label class="block text-sm mb-1">Primary image URL <span class="text-ink/40">(optional — you can upload files after saving)</span></label>
      <input name="image_url" value="" class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
    </div>
    <?php elseif ($canFull): ?>
    <div class="rounded-lg bg-mist px-3 py-2 text-xs text-ink/50">Manage product images (upload, remove, reorder, set primary) in the <strong>Images</strong> panel below.</div>
    <?php endif; ?>

    <hr class="border-line">
    <p class="text-sm text-ink/50">Pricing &amp; stock <?= $canFull ? '' : '(this is what Sales can edit)' ?></p>
    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block text-sm mb-1">Price (ALL)</label>
        <input name="price" type="number" step="1" value="<?= $v('price', '0') ?>" class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
      </div>
      <div>
        <label class="block text-sm mb-1">Old price (optional)</label>
        <input name="old_price" type="number" step="1" value="<?= h($product['old_price'] ?? '') ?>" class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
      </div>
    </div>
    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block text-sm mb-1">Stock quantity</label>
        <input name="stock_qty" type="number" step="1" value="<?= $v('stock_qty', '0') ?>" class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
      </div>
      <div>
        <label class="block text-sm mb-1">Offer label (optional)</label>
        <input name="offer_label" value="<?= $v('offer_label') ?>" class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
      </div>
    </div>
    <label class="flex items-center gap-2 text-sm">
      <input type="checkbox" name="is_on_offer" value="1" <?= !empty($product['is_on_offer']) ? 'checked' : '' ?>> On offer
    </label>
    <?php if ($canFull): ?>
      <hr class="border-line">
      <p class="text-sm text-ink/50">Collections</p>
      <div class="grid grid-cols-2 gap-2">
        <label class="flex items-center gap-2 text-sm">
          <input type="checkbox" name="is_bundle" value="1" <?= !empty($product['is_bundle']) ? 'checked' : '' ?>> Bundle / set
        </label>
        <label class="flex items-center gap-2 text-sm">
          <input type="checkbox" name="is_exclusive" value="1" <?= !empty($product['is_exclusive']) ? 'checked' : '' ?>> Online exclusive
        </label>
        <label class="flex items-center gap-2 text-sm">
          <input type="checkbox" name="is_new" value="1" <?= !empty($product['is_new']) ? 'checked' : '' ?>> New arrival
        </label>
        <label class="flex items-center gap-2 text-sm">
          <input type="checkbox" name="is_published" value="1" <?= ($isNew || !empty($product['is_published'])) ? 'checked' : '' ?>> Published
        </label>
      </div>
    <?php endif; ?>

    <div class="flex gap-3 pt-2">
      <button class="px-5 py-2.5 rounded-full bg-ink text-paper hover:bg-goldink transition"><?= $isNew ? 'Create product' : 'Save changes' ?></button>
      <a href="<?= url('/admin/products.php') ?>" class="px-5 py-2.5 rounded-full border border-line">Cancel</a>
    </div>
  </form>

  <?php if (!$isNew && $canFull): ?>
  <div class="mt-6 bg-white border border-line rounded-2xl p-6">
    <h2 class="font-serif text-xl mb-4">Images</h2>

    <!-- Upload -->
    <form method="post" enctype="multipart/form-data" class="mb-6">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= h($id) ?>">
      <input type="hidden" name="action" value="upload_images">
      <label class="block text-sm mb-1">Upload images <span class="text-ink/40">(JPG/PNG/WebP/GIF · up to 8 MB each · select several at once)</span></label>
      <div class="flex items-center gap-3">
        <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required
               class="flex-1 text-sm file:mr-3 file:px-3 file:py-1.5 file:rounded-full file:border-0 file:bg-mist file:text-ink hover:file:bg-line">
        <button class="px-4 py-2 rounded-full bg-ink text-paper text-sm hover:bg-goldink transition">Upload</button>
      </div>
    </form>

    <!-- Gallery -->
    <?php if (!$images): ?>
      <p class="text-sm text-ink/50">No images yet — upload the first one above.</p>
    <?php else: ?>
      <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
        <?php foreach ($images as $idx => $im): $first = $idx === 0; $last = $idx === count($images) - 1; ?>
          <div class="border border-line rounded-xl overflow-hidden <?= $im['is_primary'] ? 'ring-2 ring-gold' : '' ?>">
            <div class="aspect-square bg-mist">
              <img src="<?= h(img_url($im['url'])) ?>" alt="" class="w-full h-full object-cover" loading="lazy">
            </div>
            <div class="p-2 flex items-center justify-between gap-1">
              <?php if ($im['is_primary']): ?>
                <span class="text-[10px] uppercase tracking-wider text-gold font-semibold">Primary</span>
              <?php else: ?>
                <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="action" value="set_primary"><input type="hidden" name="image_id" value="<?= h($im['id']) ?>"><button class="text-[11px] text-goldink underline hover:opacity-70">Set primary</button></form>
              <?php endif; ?>
              <div class="flex items-center gap-1.5 text-ink/50">
                <?php if (!$first): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="action" value="move_image"><input type="hidden" name="image_id" value="<?= h($im['id']) ?>"><input type="hidden" name="dir" value="up"><button title="Move earlier" class="hover:text-ink">↑</button></form><?php endif; ?>
                <?php if (!$last): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="action" value="move_image"><input type="hidden" name="image_id" value="<?= h($im['id']) ?>"><input type="hidden" name="dir" value="down"><button title="Move later" class="hover:text-ink">↓</button></form><?php endif; ?>
                <form method="post" class="inline" onsubmit="return confirm('Remove this image?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="action" value="delete_image"><input type="hidden" name="image_id" value="<?= h($im['id']) ?>"><button title="Remove" class="text-red-600 hover:opacity-70">✕</button></form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../partials/footer.php';
