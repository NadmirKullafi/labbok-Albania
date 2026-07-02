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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Pricing/stock fields — everyone (tracked). Clamped to >= 0: negative
    // price/stock has no valid meaning and would otherwise flow straight
    // through to the storefront (e.g. money() rendering "-€100.00").
    $price       = max(0, (float) ($_POST['price'] ?? 0));
    $oldPrice    = $_POST['old_price'] !== '' ? max(0, (float) $_POST['old_price']) : null;
    $isOnOffer   = isset($_POST['is_on_offer']) ? 1 : 0;
    $offerLabel  = trim($_POST['offer_label'] ?? '') ?: null;
    $stockQty    = max(0, (int) ($_POST['stock_qty'] ?? 0));

    if ($isNew) {
        // admin-only path; all fields present
        $name = trim($_POST['name'] ?? '');
        if ($name === '') { $error = 'Name is required.'; }
        if (!$error) {
            $newId = uuid();
            $slug  = slugify($_POST['slug'] ?? '') ?: slugify($name);
            db()->prepare(
                'INSERT INTO ' . tbl('products') .
                ' (id,category_id,name,slug,description,ingredients,size,price,old_price,is_on_offer,offer_label,stock_qty,is_published)' .
                ' VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $newId,
                $_POST['category_id'] ?: null,
                $name, $slug,
                trim($_POST['description'] ?? '') ?: null,
                trim($_POST['ingredients'] ?? '') ?: null,
                trim($_POST['size'] ?? '') ?: null,
                $price, $oldPrice, $isOnOffer, $offerLabel, $stockQty,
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
                'name'        => trim($_POST['name'] ?? $product['name']),
                'slug'        => slugify($_POST['slug'] ?? '') ?: $product['slug'],
                'description' => trim($_POST['description'] ?? '') ?: null,
                'ingredients' => trim($_POST['ingredients'] ?? '') ?: null,
                'size'        => trim($_POST['size'] ?? '') ?: null,
                'category_id' => $_POST['category_id'] ?: null,
                'is_published' => isset($_POST['is_published']) ? 1 : 0,
            ];
            $cols = array_merge($cols, ['name', 'slug', 'description', 'ingredients', 'size', 'category_id', 'is_published']);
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

// current primary image for the form
$imgUrl = '';
if (!$isNew) {
    $s = db()->prepare('SELECT url FROM ' . tbl('product_images') . ' WHERE product_id = ? AND is_primary = 1 LIMIT 1');
    $s->execute([$id]);
    $imgUrl = (string) ($s->fetchColumn() ?: '');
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
      <label class="block text-sm mb-1">Description</label>
      <textarea name="description" rows="3" <?= $disabled ?> class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none disabled:bg-paper disabled:text-ink/50"><?= $v('description') ?></textarea>
    </div>
    <div>
      <label class="block text-sm mb-1">Ingredients</label>
      <textarea name="ingredients" rows="2" <?= $disabled ?> class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none disabled:bg-paper disabled:text-ink/50"><?= $v('ingredients') ?></textarea>
    </div>
    <div>
      <label class="block text-sm mb-1">Primary image URL</label>
      <input name="image_url" value="<?= h($imgUrl) ?>" <?= $disabled ?> class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none disabled:bg-paper disabled:text-ink/50">
    </div>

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
      <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_published" value="1" <?= ($isNew || !empty($product['is_published'])) ? 'checked' : '' ?>> Published
      </label>
    <?php endif; ?>

    <div class="flex gap-3 pt-2">
      <button class="px-5 py-2.5 rounded-full bg-ink text-paper hover:bg-goldink transition"><?= $isNew ? 'Create product' : 'Save changes' ?></button>
      <a href="<?= url('/admin/products.php') ?>" class="px-5 py-2.5 rounded-full border border-line">Cancel</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../partials/footer.php';
