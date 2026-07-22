<?php
require __DIR__ . '/../app.php';
require_role(['admin', 'superadmin']);
require_csrf();

$dir = __DIR__ . '/../assets/stock/locations/';
if (!is_dir($dir)) { @mkdir($dir, 0775, true); }

$TYPES = ['store' => 'Store', 'pharmacy' => 'Pharmacy / stockist'];

/**
 * Delete a location photo file, but only if it actually lives inside the
 * uploads directory. Seeded/shared assets (e.g. assets/stock/na-gjeni.jpg)
 * and remote URLs must never be touched.
 */
$deletePhotoFile = function (?string $photo) use ($dir): void {
    if (!$photo || preg_match('#^https?://#i', $photo)) { return; }
    $abs = realpath(__DIR__ . '/../' . $photo);
    $uploadsDir = realpath($dir);
    if ($abs && $uploadsDir && str_starts_with($abs, $uploadsDir)) {
        @unlink($abs);
    }
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $id  = (string) ($_POST['id'] ?? '');

    if ($act === 'delete') {
        $row = db()->prepare('SELECT name, photo FROM ' . tbl('locations') . ' WHERE id = ? LIMIT 1');
        $row->execute([$id]);
        if ($r = $row->fetch()) {
            db()->prepare('DELETE FROM ' . tbl('locations') . ' WHERE id = ?')->execute([$id]);
            audit_log('delete', 'location', $id, ['name' => ['old' => $r['name'], 'new' => null]]);
            $deletePhotoFile($r['photo']);
            flash('Location deleted.');
        }
        redirect('/admin/locations.php');
    }

    $data = [
        'name'       => trim((string) ($_POST['name'] ?? '')),
        'address'    => trim((string) ($_POST['address'] ?? '')),
        'city'       => trim((string) ($_POST['city'] ?? '')),
        'hours'      => trim((string) ($_POST['hours'] ?? '')),
        'phone'      => trim((string) ($_POST['phone'] ?? '')) ?: null,
        'maps_url'   => trim((string) ($_POST['maps_url'] ?? '')) ?: null,
        // Cast before the lookup: array_key_exists() throws TypeError on an array offset,
        // so a crafted `type[]=x` would otherwise be an uncaught fatal.
        'type'       => array_key_exists((string) ($_POST['type'] ?? ''), $TYPES) ? (string) $_POST['type'] : 'store',
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        'is_active'  => isset($_POST['is_active']) ? 1 : 0,
    ];

    // Only accept http(s) map links — a javascript: or data: URL here would be
    // rendered straight into an href on the storefront.
    if ($data['maps_url'] !== null && !preg_match('#^https?://#i', $data['maps_url'])) {
        $data['maps_url'] = null;
    }

    if ($data['name'] === '' || $data['address'] === '') {
        flash('Name and address are required.', 'err');
        redirect('/admin/locations.php');
    }

    // Optional photo upload, validated by real MIME type rather than extension.
    $photo = null;
    $photoError = null;
    // Every path that drops the file must set $photoError, or the admin gets a plain
    // success message and never learns their photo did not attach.
    if (!empty($_FILES['photo']['name'])) {
        $upErr = $_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($upErr !== UPLOAD_ERR_OK) {
            $photoError = ($upErr === UPLOAD_ERR_INI_SIZE || $upErr === UPLOAD_ERR_FORM_SIZE)
                ? 'Photo skipped — the file exceeds the server upload limit.'
                : 'Photo skipped — the upload did not complete.';
        } else {
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($_FILES['photo']['tmp_name']);
            if (!isset($allowed[$mime])) {
                $photoError = 'Photo skipped — only JPG, PNG or WebP are accepted.';
            } elseif (($_FILES['photo']['size'] ?? 0) > 8 * 1024 * 1024) {
                $photoError = 'Photo skipped — 8MB maximum.';
            } else {
                $fname = 'loc-' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $dir . $fname)) {
                    $photo = 'assets/stock/locations/' . $fname;
                } else {
                    $photoError = 'Photo skipped — the file could not be saved.';
                }
            }
        }
    }

    if ($act === 'create') {
        $newId = uuid();
        db()->prepare(
            'INSERT INTO ' . tbl('locations') .
            ' (id, name, address, city, hours, phone, maps_url, photo, type, sort_order, is_active)
              VALUES (?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $newId, $data['name'], $data['address'], $data['city'], $data['hours'], $data['phone'],
            $data['maps_url'], $photo, $data['type'], $data['sort_order'], $data['is_active'],
        ]);
        audit_log('create', 'location', $newId, ['name' => ['old' => null, 'new' => $data['name']]]);
        flash($photoError ? 'Location added. ' . $photoError : 'Location added.', $photoError ? 'err' : 'ok');

    } elseif ($act === 'update') {
        $cur = db()->prepare('SELECT * FROM ' . tbl('locations') . ' WHERE id = ? LIMIT 1');
        $cur->execute([$id]);
        if ($old = $cur->fetch()) {
            $newPhoto = $photo; // non-null only when a new upload just succeeded
            $photo = $photo ?? $old['photo']; // keep the existing photo when none was uploaded
            db()->prepare(
                'UPDATE ' . tbl('locations') .
                ' SET name=?, address=?, city=?, hours=?, phone=?, maps_url=?, photo=?, type=?, sort_order=?, is_active=?
                  WHERE id = ?'
            )->execute([
                $data['name'], $data['address'], $data['city'], $data['hours'], $data['phone'],
                $data['maps_url'], $photo, $data['type'], $data['sort_order'], $data['is_active'], $id,
            ]);
            // A new photo replaced a different previous one — clean up the orphaned file.
            if ($newPhoto !== null && $old['photo'] && $old['photo'] !== $newPhoto) {
                $deletePhotoFile($old['photo']);
            }
            $changes = diff_changes($old, $data + ['photo' => $photo],
                ['name','address','city','hours','phone','maps_url','photo','type','sort_order','is_active']);
            if ($changes) audit_log('update', 'location', $id, $changes);
            flash($photoError ? 'Location saved. ' . $photoError : 'Location saved.', $photoError ? 'err' : 'ok');
        }
    }
    redirect('/admin/locations.php');
}

$rows = db()->query('SELECT * FROM ' . tbl('locations') . ' ORDER BY sort_order, name')->fetchAll();
$editId = (string) ($_GET['edit'] ?? '');
$edit = null;
foreach ($rows as $r) { if ($r['id'] === $editId) { $edit = $r; break; } }

$pageTitle = 'Locations';
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/_nav.php';

/** Render the shared create/edit form. */
$form = function (?array $row) use ($TYPES) {
    $v = function (string $k, $d = '') use ($row) { return $row[$k] ?? $d; };
    ?>
    <form method="post" enctype="multipart/form-data" class="space-y-4 bg-white border border-line rounded-2xl p-6">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= $row ? 'update' : 'create' ?>">
      <?php if ($row): ?><input type="hidden" name="id" value="<?= h($row['id']) ?>"><?php endif; ?>

      <p class="text-sm font-medium"><?= $row ? 'Edit location' : 'Add a location' ?></p>

      <div class="grid sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm mb-1">Name *</label>
          <input name="name" required value="<?= h($v('name')) ?>" placeholder="LABBOK Tiranë"
                 class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
        </div>
        <div>
          <label class="block text-sm mb-1">City</label>
          <input name="city" value="<?= h($v('city')) ?>" placeholder="Tiranë"
                 class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
        </div>
      </div>

      <div>
        <label class="block text-sm mb-1">Address *</label>
        <input name="address" required value="<?= h($v('address')) ?>" placeholder="Liqeni i Thatë"
               class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
      </div>

      <div class="grid sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm mb-1">Opening hours</label>
          <input name="hours" value="<?= h($v('hours')) ?>" placeholder="Hën–Sht 09:00–20:00"
                 class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
        </div>
        <div>
          <label class="block text-sm mb-1">Phone</label>
          <input name="phone" value="<?= h($v('phone')) ?>" placeholder="+355 69 …"
                 class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
        </div>
      </div>

      <div>
        <label class="block text-sm mb-1">Google Maps link</label>
        <input name="maps_url" value="<?= h($v('maps_url')) ?>" placeholder="https://maps.google.com/?q=…"
               class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
        <p class="text-xs text-ink/40 mt-1">Must start with http:// or https:// — anything else is discarded.</p>
      </div>

      <div class="grid sm:grid-cols-3 gap-4">
        <div>
          <label class="block text-sm mb-1">Type</label>
          <select name="type" class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
            <?php foreach ($TYPES as $key => $label): ?>
              <option value="<?= h($key) ?>" <?= $v('type', 'store') === $key ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-sm mb-1">Sort order</label>
          <input name="sort_order" type="number" step="1" value="<?= h((string) $v('sort_order', 0)) ?>"
                 class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
        </div>
        <div class="flex items-end">
          <label class="flex items-center gap-2 text-sm pb-2.5">
            <input type="checkbox" name="is_active" value="1" <?= (int) $v('is_active', 1) ? 'checked' : '' ?>>
            Visible on the site
          </label>
        </div>
      </div>

      <div>
        <label class="block text-sm mb-1">Photo</label>
        <?php if ($v('photo')): ?>
          <img src="<?= h(img_url($v('photo'))) ?>" alt="" class="w-40 h-28 object-cover rounded-lg border border-line mb-2">
        <?php endif; ?>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="text-sm">
        <p class="text-xs text-ink/40 mt-1">JPG, PNG or WebP, 8MB max. Leave empty to keep the current photo.</p>
      </div>

      <button class="px-5 py-2.5 rounded-full bg-ink text-paper hover:bg-goldink transition">
        <?= $row ? 'Save location' : 'Add location' ?>
      </button>
      <?php if ($row): ?>
        <a href="<?= url('/admin/locations.php') ?>" class="ml-3 text-sm text-ink/50 hover:text-ink">Cancel</a>
      <?php endif; ?>
    </form>
    <?php
};
?>
<div class="max-w-4xl mx-auto px-5 py-8">
  <h1 class="font-serif text-3xl mb-2">Store locations</h1>
  <p class="text-sm text-ink/50 mb-6">
    Shown in the “Na gjeni” section on the homepage. With one active location the section
    renders as a large split panel; with two or more it becomes a card grid.
  </p>

  <?php if ($rows): ?>
    <div class="border border-line rounded-2xl overflow-hidden mb-8 bg-white">
      <?php foreach ($rows as $r): ?>
        <div class="flex items-center gap-4 px-4 py-3 border-b border-line last:border-0">
          <?php if ($r['photo']): ?>
            <img src="<?= h(img_url($r['photo'])) ?>" alt="" class="w-16 h-12 object-cover rounded">
          <?php else: ?>
            <div class="w-16 h-12 rounded bg-mist"></div>
          <?php endif; ?>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium truncate"><?= h($r['name']) ?>
              <?php if (!$r['is_active']): ?><span class="ml-2 text-[10px] uppercase tracking-wider text-ink/40">hidden</span><?php endif; ?>
            </p>
            <p class="text-xs text-ink/50 truncate"><?= h(trim($r['address'] . ' · ' . $r['city'], ' ·')) ?></p>
          </div>
          <a href="<?= url('/admin/locations.php?edit=' . urlencode($r['id'])) ?>" class="text-sm text-ink/60 hover:text-ink">Edit</a>
          <form method="post" onsubmit="return confirm('Delete this location?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= h($r['id']) ?>">
            <button class="text-sm text-sale hover:opacity-70">Delete</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="text-sm text-ink/50 mb-8">No locations yet — the homepage section is hidden until you add one.</p>
  <?php endif; ?>

  <?php $form($edit); ?>
</div>
<?php require __DIR__ . '/../partials/footer.php';
