<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

/** HTML-escape for safe output. */
function h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** Build an app URL (prefixes BASE_URL). */
function url(string $path = '/'): string
{
    return BASE_URL . $path;
}

/** Redirect to an in-app path and stop. */
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

/** RFC-4122 v4 UUID. */
function uuid(): string
{
    $d = random_bytes(16);
    $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
    $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
}

/** CSRF token for the current session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Hidden CSRF input for forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

/** Verify the CSRF token from a POST. */
function csrf_verify(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

/** Set (write) or read-and-clear a one-shot flash message. */
function flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Make a URL-safe slug from a string. */
function slugify(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    return trim($s, '-');
}

/** Format a price in the store currency. */
function money($amount, ?string $currency = null): string
{
    $currency = $currency ?: store_currency();
    if ($currency === 'EUR') {
        return '€' . number_format((float) $amount, 2, '.', ',');
    }
    if ($currency === 'ALL') {
        // Albanian Lek: no decimals, dot as thousands separator, trailing "L".
        return number_format((float) $amount, 0, ',', '.') . ' L';
    }
    return number_format((float) $amount, 2, '.', ',') . ' ' . $currency;
}

// ── Operational settings (labbok_settings key/value store) ───────────────
/** Internal by-reference cache so set_setting() can invalidate within a request. */
function &_settings_cache()
{
    static $cache = null;
    return $cache;
}

/** Read a setting, falling back to $default when absent (or on any DB error). */
function setting(string $key, $default = null)
{
    $cache = &_settings_cache();
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT `key`, `value` FROM ' . tbl('settings')) as $row) {
                $cache[$row['key']] = $row['value'];
            }
        } catch (\Throwable $e) {
            $cache = []; // settings table not migrated yet — callers use defaults
        }
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}

/** Upsert a setting and refresh the in-request cache. */
function set_setting(string $key, $value): void
{
    db()->prepare(
        'INSERT INTO ' . tbl('settings') . ' (`key`, `value`) VALUES (?, ?)' .
        ' ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
    )->execute([$key, (string) $value]);
    $cache = &_settings_cache();
    if (is_array($cache)) $cache[$key] = (string) $value;
}

/** The store's active display/checkout currency (default Albanian Lek). */
function store_currency(): string
{
    return (string) setting('currency', 'ALL');
}

/**
 * Shipping cost for a given subtotal, per the admin-configured flat rate and
 * free-shipping threshold. Empty cart ships free; at/above the threshold, free.
 */
function shipping_for(float $subtotal): float
{
    if ($subtotal <= 0) return 0.0;
    $flat = (float) setting('shipping_flat', 300);
    $free = (float) setting('free_shipping_threshold', 0);
    if ($free > 0 && $subtotal >= $free) return 0.0;
    return max(0.0, $flat);
}

/**
 * Resolve an image src. Absolute http(s) URLs pass through; anything else is
 * treated as a path inside the app and prefixed with BASE_URL.
 *
 * A `?v=<mtime>` cache-buster is appended for local files. Product photos are
 * replaced in place — the filename has to stay stable because
 * labbok_product_images.url stores it — so without this a visitor who already
 * has the old photo cached keeps seeing it long after it changed. That is not
 * hypothetical: after the catalogue was re-shot, the homepage carousel kept
 * serving the previous images from browser cache. The mtime only changes when
 * the file does, so this stays cache-friendly.
 */
function img_url(?string $path): string
{
    $path = (string) $path;
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path)) return $path;

    $rel = ltrim($path, '/');
    $url = BASE_URL . '/' . $rel;

    // stat() is cheap and OS-cached, but a page can carry 30+ images, so remember
    // each path for the rest of the request.
    static $stamps = [];
    if (!array_key_exists($rel, $stamps)) {
        $file = dirname(__DIR__) . '/' . $rel;
        $stamps[$rel] = is_file($file) ? filemtime($file) : null;
    }
    return $stamps[$rel] === null ? $url : $url . '?v=' . $stamps[$rel];
}

/**
 * Build an audit change-set comparing $old vs $new across $fields.
 * Returns ['field' => ['old' => .., 'new' => ..]] for changed fields only.
 */
function diff_changes(array $old, array $new, array $fields): array
{
    $c = [];
    foreach ($fields as $f) {
        $o = $old[$f] ?? null;
        $n = $new[$f] ?? null;
        if ((string) $o !== (string) $n) {
            $c[$f] = ['old' => $o, 'new' => $n];
        }
    }
    return $c;
}

/** Require a valid CSRF POST or stop with 400. */
function require_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify()) {
        http_response_code(400);
        die('Bad request (CSRF). Go back and try again.');
    }
}

/** Generate a human-readable order number, e.g. LB-20260619-AB12CD. */
function order_number(): string
{
    return 'LB-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}

// ── Session cart: $_SESSION['cart'] = [product_id => qty] ──
function cart_items(): array { return $_SESSION['cart'] ?? []; }

/** Available stock for a published product, or null if it doesn't exist / isn't published. */
function product_stock(string $productId): ?int
{
    $stmt = db()->prepare('SELECT stock_qty FROM ' . tbl('products') . ' WHERE id = ? AND is_published = 1');
    $stmt->execute([$productId]);
    $stock = $stmt->fetchColumn();
    return $stock === false ? null : (int) $stock;
}

function cart_add(string $productId, int $qty = 1): void
{
    $stock = product_stock($productId);
    if ($stock === null) { return; }
    $cart = cart_items();
    $qty = min(($cart[$productId] ?? 0) + max(1, $qty), $stock);
    if ($qty <= 0) { unset($cart[$productId]); } else { $cart[$productId] = $qty; }
    $_SESSION['cart'] = $cart;
}

function cart_set(string $productId, int $qty): void
{
    $cart = cart_items();
    if ($qty <= 0) { unset($cart[$productId]); $_SESSION['cart'] = $cart; return; }
    $stock = product_stock($productId);
    $qty = $stock === null ? 0 : min($qty, $stock);
    if ($qty <= 0) { unset($cart[$productId]); } else { $cart[$productId] = $qty; }
    $_SESSION['cart'] = $cart;
}

function cart_remove(string $productId): void
{
    $cart = cart_items();
    unset($cart[$productId]);
    $_SESSION['cart'] = $cart;
}

function cart_clear(): void { unset($_SESSION['cart']); }

function cart_count(): int { return array_sum(cart_items()); }

// ── Session wishlist (favourites): $_SESSION['wishlist'] = [product_id, ...] ──
function wishlist_items(): array { return $_SESSION['wishlist'] ?? []; }

/** Toggle a product in/out of the wishlist. Returns the new state (true = now saved). */
function wishlist_toggle(string $productId): bool
{
    $list = wishlist_items();
    if (in_array($productId, $list, true)) {
        $list = array_values(array_diff($list, [$productId]));
        $_SESSION['wishlist'] = $list;
        return false;
    }
    $list[] = $productId;
    $_SESSION['wishlist'] = $list;
    return true;
}

function wishlist_count(): int { return count(wishlist_items()); }

// ── Seasonal collections: map a season key to the category slugs that represent it ──
function season_category_map(): array
{
    return [
        'pranvere' => ['cleansers', 'mists-tonics', 'essential-oils'],
        'vere'     => ['sun-care', 'mists-tonics', 'body-care'],
        'vjeshte'  => ['serums-treatments', 'face-care', 'eye-care'],
        'dimer'    => ['face-care', 'body-care', 'sets-bundles'],
    ];
}

function season_meta(): array
{
    return [
        /* `gen` is the genitive form used after "Koleksioni i …". Concatenating the plain
           label produced "Koleksioni i Verë", which is not Albanian — it needs "i Verës". */
        'pranvere' => ['label' => 'Pranverë',  'gen' => 'Pranverës', 'tag' => 'Çelja e natyrës',           'icon' => 'flower'],
        'vere'     => ['label' => 'Verë',      'gen' => 'Verës',     'tag' => 'Diell i fortë, mbrojtje',   'icon' => 'sun'],
        'vjeshte'  => ['label' => 'Vjeshtë',   'gen' => 'Vjeshtës',  'tag' => 'Rigjenerim & rikuperim',    'icon' => 'leaf'],
        'dimer'    => ['label' => 'Dimër',     'gen' => 'Dimrit',    'tag' => 'Ngrohtësi & ushqim i thellë','icon' => 'snow'],
    ];
}

/**
 * Map a calendar month (1–12) to a season key. Pure — no DB, no clock — so the
 * mapping is unit-testable. Out-of-range months clamp rather than throw.
 */
function season_for_month(int $month): string
{
    $m = max(1, min(12, $month));
    if ($m >= 3 && $m <= 5)  return 'pranvere';
    if ($m >= 6 && $m <= 8)  return 'vere';
    if ($m >= 9 && $m <= 11) return 'vjeshte';
    return 'dimer';
}

/**
 * The season the storefront should currently present.
 * A `season_override` setting pins it (for campaigns or previews); anything else
 * — blank, missing, or an unrecognised value — falls back to the server month.
 */
function current_season(): string
{
    $override = (string) setting('season_override', '');
    return array_key_exists($override, season_meta())
        ? $override
        : season_for_month((int) date('n'));
}

/**
 * Resolve the hero background for a season, preferring a dedicated photo and
 * degrading to the shared video. Returns app-root-relative paths (or nulls).
 *
 * $root exists so tests can point at a fixture directory; production callers
 * omit it. The key is validated against season_meta() before it ever reaches a
 * path, so a hostile key cannot walk the filesystem.
 */
function season_hero(string $key, ?string $root = null): array
{
    $none = ['photo' => null, 'video' => null];
    if (!array_key_exists($key, season_meta())) return $none;

    $root = rtrim($root ?? __DIR__ . '/..', '/');

    foreach (['jpg', 'png', 'webp'] as $ext) {
        $rel = 'assets/stock/hero-' . $key . '.' . $ext;
        if (is_file($root . '/' . $rel)) return ['photo' => $rel, 'video' => null];
    }

    $legacy = 'assets/stock/season-' . $key . '.jpg';
    if (is_file($root . '/' . $legacy)) return ['photo' => $legacy, 'video' => null];

    $video = 'assets/videos/hero.mp4';
    return is_file($root . '/' . $video)
        ? ['photo' => null, 'video' => $video]
        : $none;
}
