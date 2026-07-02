# Skin-Concern Tags ("Shop by Concern") Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Wire the existing (currently non-functional) "Bli sipas shqetësimit" homepage
tiles to real product data via a new many-to-many concern taxonomy, and expose the
same taxonomy as a shop-page filter and an admin editing control.

**Architecture:** Two new tables (`labbok_concerns`, `labbok_product_concerns`)
following the existing `labbok_product_images` many-to-many pattern. A seed SQL
file creates the 8 concerns and tags all 99 product↔concern pairs. `index.php`,
`shop.php`, and `admin/product-edit.php` are each modified to read/write this data.

**Tech Stack:** PHP 8 + PDO, MySQL/MariaDB, no build step, no test framework (this
project has none — verification is via `php -l`, direct SQL checks, and browser
smoke tests, matching how the rest of the codebase is verified).

## Global Constraints

- All tables prefixed `labbok_`, accessed via the `tbl()` helper — never hardcode
  table names.
- Every data-changing admin action must call `audit_log()` (`includes/audit.php`).
- Forms use `csrf_field()` / `csrf_verify()` (already present on the pages we're
  touching — do not remove).
- Follow existing code style: no comments unless explaining non-obvious *why*,
  Tailwind utility classes matching surrounding markup exactly.
- DB connection for manual verification: `C:/xampp/mysql/bin/mysql.exe -h127.0.0.1 -uroot --default-character-set=utf8mb4 labbok`
- PHP binary for lint checks: `C:/xampp/php/php.exe`

---

## Task 1: Concern schema + seed data

**Files:**
- Create: `labbok-store/database/labbok_concerns_seed.sql`

**Interfaces:**
- Produces: table `labbok_concerns` (`id CHAR(36)`, `name VARCHAR(120)`, `slug VARCHAR(120)`, `image VARCHAR(255)`, `sort_order INT`, `is_active TINYINT(1)`) and `labbok_product_concerns` (`product_id CHAR(36)`, `concern_id CHAR(36)`, composite PK). Both consumed by Tasks 2–4 via `tbl('concerns')` / `tbl('product_concerns')`.

- [ ] **Step 1: Write the schema + seed SQL file**

Create `labbok-store/database/labbok_concerns_seed.sql`:

```sql
-- ─────────────────────────────────────────────────────────────
--  LABBOK — skin-concern tags ("Shop by Concern")
--  Run after labbok_schema.sql + labbok_seed_catalog.sql.
-- ─────────────────────────────────────────────────────────────
USE `labbok`;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `labbok_concerns` (
  `id`          CHAR(36)     NOT NULL,
  `name`        VARCHAR(120) NOT NULL,
  `slug`        VARCHAR(120) NOT NULL,
  `image`       VARCHAR(255) NOT NULL,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_concerns_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `labbok_product_concerns` (
  `product_id` CHAR(36) NOT NULL,
  `concern_id` CHAR(36) NOT NULL,
  PRIMARY KEY (`product_id`, `concern_id`),
  CONSTRAINT `fk_pc_product` FOREIGN KEY (`product_id`) REFERENCES `labbok_products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pc_concern` FOREIGN KEY (`concern_id`) REFERENCES `labbok_concerns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `labbok_concerns` (`id`, `name`, `slug`, `image`, `sort_order`) VALUES
  (UUID(), 'Hidratim',           'hidratim',  'assets/stock/concern-hidratim.jpg', 1),
  (UUID(), 'Anti-Age',           'anti-age',  'assets/stock/concern-antiage.jpg',  2),
  (UUID(), 'Shkëlqim',           'shkelqim',  'assets/stock/concern-shkelqim.jpg', 3),
  (UUID(), 'Qetësues',           'qetesues',  'assets/stock/concern-qetesues.jpg', 4),
  (UUID(), 'Mbushje',            'mbushje',   'assets/stock/concern-pastrim.jpg',  5),
  (UUID(), 'Fortësim',           'fortesim',  'assets/stock/concern-fortesim.jpg', 6),
  (UUID(), 'Lëkurë e ndjeshme',  'ndjeshme',  'assets/stock/concern-ndjeshme.jpg', 7),
  (UUID(), 'Ton i njëtrajtshëm', 'ton',       'assets/stock/concern-ton.jpg',      8);

-- Anti-Age (10 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'anti-age'
WHERE p.slug IN (
  'labbok-advance-antiaging-day-cream-50ml',
  'labbok-night-cream-enhanced-anti-aging-50ml',
  'labbok-age-defense-mist-prebiotics-anti-aging-100ml',
  'labbok-nourishing-drops-30ml',
  'labbok-super-eye-lifting-serum-15ml',
  'labbok-eye-cream-dark-circles-puffiness-20ml',
  'hydration-radiance-set',
  'labbok-eye-care-combo',
  'premium-anti-aging-bundle',
  'labbok-advanced-antiaging-combo'
);

-- Qetësues — Damage + Blemishes/Acne merged (13 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'qetesues'
WHERE p.slug IN (
  'labbok-cleansing-foam-with-anti-pollution-filters-150-ml',
  'labbok-prebiotic-micellar-water-250ml',
  'labbok-24h-il-free-moisturizing-cream-50ml',
  'labbok-serum-all-vitamins-with-prebiotics-30ml',
  'labbok-energy-booster-mist-prebiotics-100ml',
  'labbok-green-face-mask-50ml',
  'labbok-ultimate-cleansing-bundle',
  'hydration-prebiotics-supreme-bundle',
  'labbok-hydra-booster-combo',
  'hydration-radiance-set',
  'labbok-summer-essentials-set',
  'labbok-summer-glow-set',
  'tinted-mineral-sunscreen-spf-30-cleansing-foam-with-uv-filters'
);

-- Hidratim (15 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'hidratim'
WHERE p.slug IN (
  'labbok-energy-booster-mist-prebiotics-100ml',
  'labbok-3-in-1-milk-cleansing-150-ml',
  'labbok-restorative-calendula-face-and-body-cream-100ml',
  'labbok-triple-hyaluronic-acid-serum-15ml',
  'labbok-day-cream-hydration-and-glow-50ml',
  'labbok-24h-il-free-moisturizing-cream-50ml',
  'labbok-eye-patches',
  'labbok-eye-cream-dark-circles-puffiness-20ml',
  'labbokiss-lip-balm-sweet-berries-15ml',
  'labbokiss-lip-balm-vanilla-caramel-15ml',
  'hydration-radiance-set',
  'labbok-eye-care-combo',
  'labbok-hydra-booster-combo',
  'labbok-summer-essentials-set',
  'labbok-summer-glow-set'
);

-- Shkëlqim — Skin Quality (15 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'shkelqim'
WHERE p.slug IN (
  'labbok-3-in-1-milk-cleansing-150-ml',
  'labbok-prebiotic-micellar-water-250ml',
  'labbok-serum-all-vitamins-with-prebiotics-30ml',
  'labbok-energy-booster-mist-prebiotics-100ml',
  'labbokiss-lip-balm-sweet-berries-15ml',
  'labbokiss-lip-balm-vanilla-caramel-15ml',
  'labbok-eye-cream-dark-circles-puffiness-20ml',
  'labbok-mineral-sunscreen-30-spf-50ml',
  'labbok-green-face-mask-50ml',
  'hydration-radiance-set',
  'labbok-eye-care-combo',
  'labbok-lightening-cream-tinted-sunscreen-spf-30',
  'labbok-summer-essentials-set',
  'labbok-summer-glow-set',
  'tinted-mineral-sunscreen-spf-30-cleansing-foam-with-uv-filters'
);

-- Lëkurë e ndjeshme — Sensitivity (12 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'ndjeshme'
WHERE p.slug IN (
  'labbok-prebiotic-micellar-water-250ml',
  'labbok-restorative-calendula-face-and-body-cream-100ml',
  'labbokiss-lip-balm-sweet-berries-15ml',
  'labbokiss-lip-balm-vanilla-caramel-15ml',
  'labbok-eye-cream-dark-circles-puffiness-20ml',
  'labbok-mineral-sunscreen-30-spf-50ml',
  'hydration-radiance-set',
  'labbok-eye-care-combo',
  'labbok-lightening-cream-tinted-sunscreen-spf-30',
  'labbok-summer-essentials-set',
  'labbok-summer-glow-set',
  'tinted-mineral-sunscreen-spf-30-cleansing-foam-with-uv-filters'
);

-- Fortësim — Firming (11 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'fortesim'
WHERE p.slug IN (
  'labbok-super-eye-lifting-serum-15ml',
  'labbok-advance-antiaging-day-cream-50ml',
  'labbok-night-cream-enhanced-anti-aging-50ml',
  'labbok-eye-cream-dark-circles-puffiness-20ml',
  'labbok-age-defense-mist-prebiotics-anti-aging-100ml',
  'labbokiss-lip-balm-sweet-berries-15ml',
  'labbokiss-lip-balm-vanilla-caramel-15ml',
  'hydration-radiance-set',
  'labbok-eye-care-combo',
  'premium-anti-aging-bundle',
  'labbok-advanced-antiaging-combo'
);

-- Mbushje — Plumpness (19 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'mbushje'
WHERE p.slug IN (
  'labbok-3-in-1-milk-cleansing-150-ml',
  'labbok-cleansing-foam-with-anti-pollution-filters-150-ml',
  'labbok-triple-hyaluronic-acid-serum-15ml',
  'labbokiss-lip-balm-sweet-berries-15ml',
  'labbokiss-lip-balm-vanilla-caramel-15ml',
  'labbok-energy-booster-mist-prebiotics-100ml',
  'labbok-eventone-peptides-lightening-serum',
  'labbok-mineral-sunscreen-30-spf-50ml',
  'labbok-eye-cream-dark-circles-puffiness-20ml',
  'labbok-super-eye-lifting-serum-15ml',
  'hydration-radiance-set',
  'labbok-eye-care-combo',
  'labbok-ultimate-cleansing-bundle',
  'hydration-prebiotics-supreme-bundle',
  'labbok-hydra-booster-combo',
  'labbok-lightening-cream-tinted-sunscreen-spf-30',
  'labbok-summer-essentials-set',
  'labbok-summer-glow-set',
  'tinted-mineral-sunscreen-spf-30-cleansing-foam-with-uv-filters'
);

-- Ton i njëtrajtshëm — Pigmentation (4 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'ton'
WHERE p.slug IN (
  'labbok-eventone-peptides-lightening-serum',
  'labbok-skin-lightening-cream-30ml',
  'skin-lightening-combo-box',
  'labbok-lightening-cream-tinted-sunscreen-spf-30'
);
```

- [ ] **Step 2: Run the SQL against the live dev database**

Run:
```
C:/xampp/mysql/bin/mysql.exe -h127.0.0.1 -uroot --default-character-set=utf8mb4 labbok < "labbok-store/database/labbok_concerns_seed.sql"
```
Expected: no output, exit code 0 (the file has no `SELECT`, so silence is success).

- [ ] **Step 3: Verify row counts**

Run:
```
C:/xampp/mysql/bin/mysql.exe -h127.0.0.1 -uroot --default-character-set=utf8mb4 labbok -e "SELECT COUNT(*) AS concerns FROM labbok_concerns; SELECT COUNT(*) AS pairs FROM labbok_product_concerns; SELECT c.slug, COUNT(*) AS n FROM labbok_product_concerns pc JOIN labbok_concerns c ON c.id = pc.concern_id GROUP BY c.slug ORDER BY c.slug;"
```
Expected: `concerns` = 8, `pairs` = 99, and per-slug counts: `anti-age`=10, `fortesim`=11, `hidratim`=15, `mbushje`=19, `ndjeshme`=12, `qetesues`=13, `shkelqim`=15, `ton`=4.

- [ ] **Step 4: Commit**

```bash
git add labbok-store/database/labbok_concerns_seed.sql
git commit -m "$(cat <<'EOF'
feat(db): add skin-concern tags schema + seed data

Adds labbok_concerns and labbok_product_concerns (many-to-many) and
tags all 99 product/concern pairs per the approved design spec.

Co-Authored-By: Claude Sonnet 5 <noreply@anthropic.com>
EOF
)"
```

---

## Task 2: Wire homepage tiles to real data

**Files:**
- Modify: `labbok-store/index.php:107-117` (the `$concerns` array) and `:334-341` (the tile render loop)

**Interfaces:**
- Consumes: `tbl('concerns')` table from Task 1 (`slug`, `name`, `image`, `is_active`, `sort_order` columns).
- Produces: tiles linking to `shop.php?concern=<slug>`, consumed by Task 3's filter.

- [ ] **Step 1: Replace the hardcoded `$concerns` array with a DB query**

In `labbok-store/index.php`, replace lines 107-117:

```php
// Skin-concern tiles — Albanian label + royalty-free stock texture (see assets/stock/ATTRIBUTIONS.md)
$concerns = [
  ['Hidratim',              'assets/stock/concern-hidratim.jpg'],
  ['Anti-Age',              'assets/stock/concern-antiage.jpg'],
  ['Shkëlqim',              'assets/stock/concern-shkelqim.jpg'],
  ['Qetësues',              'assets/stock/concern-qetesues.jpg'],
  ['Pastrim',               'assets/stock/concern-pastrim.jpg'],
  ['Fortësim',              'assets/stock/concern-fortesim.jpg'],
  ['Lëkurë e ndjeshme',     'assets/stock/concern-ndjeshme.jpg'],
  ['Ton i njëtrajtshëm',    'assets/stock/concern-ton.jpg'],
];
```

with:

```php
// Skin-concern tiles — real data from labbok_concerns (see database/labbok_concerns_seed.sql)
$concerns = db()->query(
    'SELECT name, slug, image FROM ' . tbl('concerns') . ' WHERE is_active = 1 ORDER BY sort_order'
)->fetchAll();
```

- [ ] **Step 2: Update the tile render loop to use the DB row shape and link to the filter**

In `labbok-store/index.php`, replace lines 334-341 (which currently destructure `[$cName, $cImg]` from the old array-of-arrays and link to plain `shop.php`):

```php
      <?php foreach ($concerns as [$cName, $cImg]): ?>
        <a href="<?= url('/shop.php') ?>" class="group relative block overflow-hidden" style="aspect-ratio:1;">
          <img src="<?= url('/' . ltrim($cImg, '/')) ?>" alt="<?= h($cName) ?>" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
          <div class="absolute inset-0 bg-ink/35 group-hover:bg-ink/50 transition-colors flex items-center justify-center text-center px-3">
            <span class="text-white text-[12px] md:text-[13px] font-semibold uppercase tracking-[0.12em]"><?= h($cName) ?></span>
          </div>
        </a>
      <?php endforeach; ?>
```

with:

```php
      <?php foreach ($concerns as $concern): ?>
        <a href="<?= url('/shop.php?concern=' . urlencode($concern['slug'])) ?>" class="group relative block overflow-hidden" style="aspect-ratio:1;">
          <img src="<?= url('/' . ltrim($concern['image'], '/')) ?>" alt="<?= h($concern['name']) ?>" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
          <div class="absolute inset-0 bg-ink/35 group-hover:bg-ink/50 transition-colors flex items-center justify-center text-center px-3">
            <span class="text-white text-[12px] md:text-[13px] font-semibold uppercase tracking-[0.12em]"><?= h($concern['name']) ?></span>
          </div>
        </a>
      <?php endforeach; ?>
```

- [ ] **Step 3: Lint the file**

Run: `C:/xampp/php/php.exe -l "labbok-store/index.php"`
Expected: `No syntax errors detected in labbok-store/index.php`

- [ ] **Step 4: Verify in the browser**

Start the dev server (preview tool, `labbok-dev (Documents source)` config), navigate to
`http://127.0.0.1:8088/labbok-store/index.php`, scroll to the "Bli sipas shqetësimit"
section, and inspect one tile's `href` — it must be `shop.php?concern=hidratim` (or
another real slug), not plain `shop.php`. Confirm no PHP warnings appear (check
`preview_console_logs` / page source for `Warning:` / `Fatal error:`).

- [ ] **Step 5: Commit**

```bash
git add labbok-store/index.php
git commit -m "$(cat <<'EOF'
feat(storefront): wire homepage concern tiles to real product data

Tiles were previously hardcoded and all linked to plain shop.php.
Now reads labbok_concerns and links each tile to shop.php?concern=<slug>.

Co-Authored-By: Claude Sonnet 5 <noreply@anthropic.com>
EOF
)"
```

---

## Task 3: Add concern filter to the shop page

**Files:**
- Modify: `labbok-store/shop.php`

**Interfaces:**
- Consumes: `tbl('concerns')`, `tbl('product_concerns')` from Task 1.
- Produces: `?concern=<slug>` query param support, combinable with the existing `?cat=<slug>` param.

- [ ] **Step 1: Add concern lookup + filter logic**

In `labbok-store/shop.php`, after line 22 (`$seasonSlugs = $seasonMap[$seasonKey] ?? [];`), add:

```php
$concernSlug = $_GET['concern'] ?? '';
$activeConcern = null;
if ($concernSlug !== '') {
    $cs = db()->prepare('SELECT id, name, slug FROM ' . tbl('concerns') . ' WHERE slug = ? AND is_active = 1 LIMIT 1');
    $cs->execute([$concernSlug]);
    $activeConcern = $cs->fetch() ?: null;
}
```

- [ ] **Step 2: Join and filter the product query when a concern is active**

In `labbok-store/shop.php`, modify the `$sql` build block (originally lines 24-41).
Change:

```php
$sql = 'SELECT p.id, p.name, p.price, p.old_price, p.is_on_offer, p.stock_qty,
               (SELECT url FROM ' . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img
        FROM ' . tbl('products') . ' p
        LEFT JOIN ' . tbl('categories') . ' c ON c.id = p.category_id
        WHERE p.is_published = 1';
$params = [];
if ($catSlug !== '') { $sql .= ' AND c.slug = ?'; $params[] = $catSlug; }
```

to:

```php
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
```

(The rest of the `$sql` build — season and `$q` search — stays unchanged and still
appends correctly after this block.)

- [ ] **Step 3: Show the concern name in the page header when active**

In `labbok-store/shop.php`, modify the `$activeName` block. Change:

```php
$activeName = 'Të gjitha produktet';
foreach ($cats as $c) { if ($c['slug'] === $catSlug) { $activeName = $c['name']; break; } }
if ($seasonSlugs && isset($seasonMeta[$seasonKey])) { $activeName = 'Koleksioni i ' . $seasonMeta[$seasonKey]['label']; }
if ($q !== '') { $activeName = 'Rezultate për “' . $q . '”'; }
```

to:

```php
$activeName = 'Të gjitha produktet';
foreach ($cats as $c) { if ($c['slug'] === $catSlug) { $activeName = $c['name']; break; } }
if ($seasonSlugs && isset($seasonMeta[$seasonKey])) { $activeName = 'Koleksioni i ' . $seasonMeta[$seasonKey]['label']; }
if ($activeConcern) { $activeName = $activeConcern['name']; }
if ($q !== '') { $activeName = 'Rezultate për “' . $q . '”'; }
```

- [ ] **Step 4: Preserve the `concern` param through the "add to cart" redirect and hidden field**

In `labbok-store/shop.php`, the top of the file has this add-to-cart handler (lines 5-9):

```php
if (($_POST['action'] ?? '') === 'add') {
    cart_add($_POST['product_id'] ?? '', (int) ($_POST['qty'] ?? 1));
    flash('Added to cart.');
    redirect('/shop.php' . (!empty($_POST['cat']) ? '?cat=' . urlencode($_POST['cat']) : ''));
}
```

This reads `$_POST['cat']` before `$catSlug` is defined further down, so it cannot
reference `$activeConcern` yet. Change it to redirect back to the referring page
instead, which naturally preserves every query param including `concern`. Note
`redirect()` (in `includes/helpers.php`) already prepends `BASE_URL` itself, so the
referer's path must have any existing `BASE_URL` prefix stripped before passing it
in, or it would be duplicated:

```php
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
```

Then remove the now-redundant hidden `cat` field in the product-card add-to-cart
form (around line 148), since the referer-based redirect no longer needs it:

```php
              <input type="hidden" name="cat" value="<?= h($catSlug) ?>">
```

Delete that line entirely.

- [ ] **Step 5: Lint the file**

Run: `C:/xampp/php/php.exe -l "labbok-store/shop.php"`
Expected: `No syntax errors detected in labbok-store/shop.php`

- [ ] **Step 6: Verify the filter returns the right count**

Run a direct count check matching Task 1's verification query, then compare against
the live page:
```
C:/xampp/mysql/bin/mysql.exe -h127.0.0.1 -uroot --default-character-set=utf8mb4 labbok -e "SELECT COUNT(*) FROM labbok_products p JOIN labbok_product_concerns pc ON pc.product_id=p.id JOIN labbok_concerns c ON c.id=pc.concern_id WHERE c.slug='hidratim' AND p.is_published=1;"
```
Note the count, then navigate to `http://127.0.0.1:8088/labbok-store/shop.php?concern=hidratim`
in the browser preview and confirm:
- The product count badge in the header matches the SQL count above.
- The page header shows "Hidratim" as the active name.
- Every product shown is one from the `hidratim` list in Task 1 Step 1.

- [ ] **Step 7: Verify combining `concern` with `cat` still works**

Navigate to `http://127.0.0.1:8088/labbok-store/shop.php?concern=hidratim&cat=eye-care`
and confirm the result is the intersection (only Hidratim-tagged Eye Care products —
e.g. Eye Patches, Eye Cream — not the full Hidratim list).

- [ ] **Step 8: Commit**

```bash
git add labbok-store/shop.php
git commit -m "$(cat <<'EOF'
feat(shop): add ?concern= filter alongside the existing category filter

Joins through labbok_product_concerns; combinable with ?cat=. Also
switches the add-to-cart redirect to use the referring URL so concern
(and any other future query params) survive the round-trip.

Co-Authored-By: Claude Sonnet 5 <noreply@anthropic.com>
EOF
)"
```

---

## Task 4: Admin — edit a product's concern tags

**Files:**
- Modify: `labbok-store/admin/product-edit.php`

**Interfaces:**
- Consumes: `tbl('concerns')`, `tbl('product_concerns')` from Task 1; `audit_log()` (`includes/audit.php`); `diff_changes()`, `uuid()` (`includes/helpers.php`).
- Produces: concern checkboxes persisted to `labbok_product_concerns`, audit-logged.

- [ ] **Step 1: Load the concern list and the product's currently-assigned concerns**

In `labbok-store/admin/product-edit.php`, after line 21
(`$categories = db()->query(...)->fetchAll();`), add:

```php
$allConcerns = db()->query('SELECT id, name FROM ' . tbl('concerns') . ' WHERE is_active = 1 ORDER BY sort_order')->fetchAll();
$productConcernIds = [];
if (!$isNew) {
    $pcStmt = db()->prepare('SELECT concern_id FROM ' . tbl('product_concerns') . ' WHERE product_id = ?');
    $pcStmt->execute([$id]);
    $productConcernIds = $pcStmt->fetchAll(PDO::FETCH_COLUMN);
}
```

- [ ] **Step 2: Save selected concerns on both create and update, with audit logging**

In `labbok-store/admin/product-edit.php`, in the `$isNew` branch, after the primary
image insert block (after line 57, before `audit_log('insert', 'product', ...)`),
add:

```php
            if ($canFull && !empty($_POST['concern_ids'])) {
                $insC = db()->prepare('INSERT IGNORE INTO ' . tbl('product_concerns') . ' (product_id, concern_id) VALUES (?, ?)');
                foreach ((array) $_POST['concern_ids'] as $cid) {
                    $insC->execute([$newId, $cid]);
                }
            }
```

In the update (`else`) branch, after the primary image update block (after line 100,
before `$changes = diff_changes(...)`), add:

```php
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
```

- [ ] **Step 3: Render the checkbox group in the form**

In `labbok-store/admin/product-edit.php`, in the template section, after the
"Category / Size" grid block (after line 151, the closing `</div>` of that grid,
before the Description field), add:

```php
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
```

- [ ] **Step 4: Lint the file**

Run: `C:/xampp/php/php.exe -l "labbok-store/admin/product-edit.php"`
Expected: `No syntax errors detected in labbok-store/admin/product-edit.php`

- [ ] **Step 5: Verify the save logic with a standalone PHP script (no login required)**

This project has no test framework and admin pages require a login session we don't
have credentials for in this plan, so verify the underlying save logic directly by
exercising the same INSERT/DELETE statements Step 2 added, against a real product.

Create a temporary script at
`C:/Users/User/AppData/Local/Temp/claude/verify_concern_save.php`:

```php
<?php
require 'C:/Users/User/Documents/Claude/Projects/Labook Albania/labbok-store/app.php';

$pid = db()->query("SELECT id FROM " . tbl('products') . " WHERE slug = 'labbok-eye-patches' LIMIT 1")->fetchColumn();
$hidratim = db()->query("SELECT id FROM " . tbl('concerns') . " WHERE slug = 'hidratim' LIMIT 1")->fetchColumn();
$antiage  = db()->query("SELECT id FROM " . tbl('concerns') . " WHERE slug = 'anti-age' LIMIT 1")->fetchColumn();

// Simulate: product starts tagged only Hidratim (per seed), admin adds Anti-Age too.
$before = db()->prepare("SELECT concern_id FROM " . tbl('product_concerns') . " WHERE product_id = ?");
$before->execute([$pid]);
$beforeIds = $before->fetchAll(PDO::FETCH_COLUMN);
echo "Before: " . count($beforeIds) . " concern(s)\n";

db()->prepare("DELETE FROM " . tbl('product_concerns') . " WHERE product_id = ?")->execute([$pid]);
$ins = db()->prepare("INSERT IGNORE INTO " . tbl('product_concerns') . " (product_id, concern_id) VALUES (?, ?)");
$ins->execute([$pid, $hidratim]);
$ins->execute([$pid, $antiage]);

$after = db()->prepare("SELECT c.slug FROM " . tbl('product_concerns') . " pc JOIN " . tbl('concerns') . " c ON c.id = pc.concern_id WHERE pc.product_id = ? ORDER BY c.slug");
$after->execute([$pid]);
$afterSlugs = $after->fetchAll(PDO::FETCH_COLUMN);
echo "After: " . implode(',', $afterSlugs) . "\n";

// Restore original state (Eye Patches is Hidratim-only per the seed).
db()->prepare("DELETE FROM " . tbl('product_concerns') . " WHERE product_id = ?")->execute([$pid]);
$ins->execute([$pid, $hidratim]);
$restored = db()->prepare("SELECT c.slug FROM " . tbl('product_concerns') . " pc JOIN " . tbl('concerns') . " c ON c.id = pc.concern_id WHERE pc.product_id = ?");
$restored->execute([$pid]);
echo "Restored: " . implode(',', $restored->fetchAll(PDO::FETCH_COLUMN)) . "\n";
```

Run: `C:/xampp/php/php.exe "C:/Users/User/AppData/Local/Temp/claude/verify_concern_save.php"`

Expected output:
```
Before: 1 concern(s)
After: anti-age,hidratim
Restored: hidratim
```

Delete the temporary script afterward:
`rm "C:/Users/User/AppData/Local/Temp/claude/verify_concern_save.php"`

- [ ] **Step 6: Manual browser smoke test**

Log into the admin panel with an existing admin/superadmin account, open
`http://127.0.0.1:8088/labbok-store/admin/product-edit.php?id=<id-of-any-product>`,
confirm the "Skin concerns" checkbox group appears with the product's current tags
pre-checked, toggle one, save, reload the page, and confirm the toggle persisted.
Then check `http://127.0.0.1:8088/labbok-store/admin/audit.php` shows a new
`update` / `product` row with a `concern_ids` change.

- [ ] **Step 7: Commit**

```bash
git add labbok-store/admin/product-edit.php
git commit -m "$(cat <<'EOF'
feat(admin): add skin-concern checkboxes to product edit form

Admins/superadmins can now assign a product to any of the 8 concern
tags; changes are audit-logged like every other product edit.

Co-Authored-By: Claude Sonnet 5 <noreply@anthropic.com>
EOF
)"
```

---

## Self-review notes

- **Spec coverage:** Data model (Task 1), 8-tile mapping + seed (Task 1), product
  assignments incl. bundle inheritance (Task 1), homepage wiring (Task 2), shop
  filter (Task 3), admin UI (Task 4) — every spec section has a task.
- **Type consistency:** `concern_ids[]` (POST field name), `labbok_concerns` /
  `labbok_product_concerns` (table names), `$activeConcern` (array with `id`,
  `name`, `slug` keys) are used identically across Tasks 3 and 4.
- **Out of scope reminder (carried from the spec):** the two pre-existing bundle
  data-quality issues (Supreme Hydration Bundle's copy-pasted description,
  Advanced Antiaging Combo's truncated description) are NOT fixed by this plan.
