# LABBOK Homepage Rebuild Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rebuild the LABBOK storefront homepage with a season-aware hero, a transparent-to-solid fixed navbar, one infinite in-stock product carousel, and an admin-managed store-locations section.

**Architecture:** Pure PHP includes — no build step, no framework. Season selection becomes two helpers in `includes/helpers.php` (one pure, unit-tested; one filesystem probe). The header is rewritten once and inherited by every page via `partials/header.php`. The carousel is extracted into its own partial so `index.php` stays readable. Locations get a new table, a new admin CRUD page, and an adaptive storefront section.

**Tech Stack:** PHP 8 (PDO), MySQL/MariaDB, Tailwind via CDN, vanilla JS. No composer, no npm, no test framework — this plan introduces a ~30-line assertion harness for the pure functions.

## Global Constraints

- All DB tables are prefixed `labbok_`. **Never hardcode a table name** — use `tbl('locations')`.
- Every page bootstraps with a single `require .../app.php`.
- Every data change goes through `audit_log()` (`includes/audit.php`).
- All forms use `csrf_field()` / `csrf_verify()`; admin pages call `require_role()` and `require_csrf()`.
- Storefront copy is **Albanian**. Admin UI copy is **English**. Follow the existing files.
- Palette tokens live in `partials/header.php`'s `tailwind.config`: `ink #2a2118`, `sand #f3ede3`, `clay #3d3024`, `gold #9c8052`, `line #e3ddd2`, `mist #f3efe8`.
- Fonts: `font-serif` = Cormorant Garamond, `font-sans` = DM Sans.
- Money is always rendered with `money()`; images always via `img_url()`; output always escaped with `h()`.
- The fixed header stack is **exactly 98px** (38px announcement + 60px nav). Any change to either number must change the spacer to match.
- Do **not** add Biologique Recherche assets — third-party IP.
- Run `php -l` on every PHP file you touch before committing.
- **`php` is not on this machine's PATH.** Use the absolute path `C:/xampp/php/php.exe` in every command — e.g. `C:/xampp/php/php.exe -l index.php`. The MySQL client is at `C:/xampp/mysql/bin/mysql.exe`.
- **Line numbers in this plan are from the pre-implementation files and drift as tasks land.** Locate every edit site by matching the surrounding code shown in the step, never by jumping to the quoted line number. `index.php` in particular is edited by Tasks 4, 5, and 7.
- `C:\xampp\htdocs\labbok-store` is a stale **copy** of this repo. Never edit it, and never verify against it. Serve the repo directly: `C:/xampp/php/php.exe -S localhost:5500` from `labbok-store/`.

---

## File Structure

| File | Responsibility |
|---|---|
| `tests/lib.php` | **new** — minimal assertion harness (`t_eq`, `t_ok`, `t_done`) |
| `tests/season_test.php` | **new** — unit tests for the season helpers |
| `includes/helpers.php` | **modify** — add `season_for_month()`, `current_season()`, `season_hero()` |
| `admin/settings.php` | **modify** — season override select |
| `partials/header.php` | **modify** — fixed top stack, transparency states, `nude` token, hero/carousel CSS |
| `index.php` | **modify** — seasonal hero, carousel call, locations section; four grids removed |
| `partials/product_carousel.php` | **new** — the infinite carousel markup + JS |
| `partials/product_card.php` | **modify** — optional category label |
| `database/labbok_migration_2026_07b_locations.sql` | **new** — `labbok_locations` + Tiranë seed |
| `admin/locations.php` | **new** — locations CRUD with photo upload |
| `admin/_nav.php` | **modify** — link the new page |
| `CLAUDE.md` | **modify** — import order + homepage notes |

---

### Task 1: Season helpers (TDD)

**Files:**
- Create: `labbok-store/tests/lib.php`
- Create: `labbok-store/tests/season_test.php`
- Modify: `labbok-store/includes/helpers.php` (append after `season_meta()`, currently ends line 269)

**Interfaces:**
- Consumes: `season_meta()` — existing, returns `['pranvere'|'vere'|'vjeshte'|'dimer' => ['label'=>string,'tag'=>string,'icon'=>string]]`
- Produces:
  - `season_for_month(int $month): string` — pure, returns a season key
  - `current_season(): string` — override-aware, reads `setting('season_override')`
  - `season_hero(string $key, ?string $root = null): array` — returns `['photo' => ?string, 'video' => ?string]`, paths relative to the app root

**Why `season_for_month` is split out:** `current_season()` touches the database through `setting()`, so it can't be unit-tested without a live MySQL. The month→season mapping is the part with actual logic, so it lives in a pure function that tests can drive directly. `current_season()` is then a two-line composition verified over HTTP in Task 8.

- [ ] **Step 1: Create the test harness**

Create `labbok-store/tests/lib.php`:

```php
<?php
/**
 * Minimal assertion harness. This project has no composer/phpunit, so tests are
 * plain PHP scripts run directly:  php tests/season_test.php
 * Exit code is 0 when everything passes, 1 otherwise.
 */
declare(strict_types=1);

$GLOBALS['__tests'] = ['pass' => 0, 'fail' => 0];

function t_ok(bool $cond, string $label): void
{
    if ($cond) {
        $GLOBALS['__tests']['pass']++;
        echo "  ok   $label\n";
        return;
    }
    $GLOBALS['__tests']['fail']++;
    echo "  FAIL $label\n";
}

function t_eq($expected, $actual, string $label): void
{
    if ($expected === $actual) {
        $GLOBALS['__tests']['pass']++;
        echo "  ok   $label\n";
        return;
    }
    $GLOBALS['__tests']['fail']++;
    echo "  FAIL $label\n";
    echo '       expected: ' . var_export($expected, true) . "\n";
    echo '       actual:   ' . var_export($actual, true) . "\n";
}

function t_done(): void
{
    $r = $GLOBALS['__tests'];
    echo "\n{$r['pass']} passed, {$r['fail']} failed\n";
    exit($r['fail'] > 0 ? 1 : 0);
}
```

- [ ] **Step 2: Write the failing test**

Create `labbok-store/tests/season_test.php`:

```php
<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/../includes/helpers.php';

echo "season_for_month\n";
t_eq('dimer',    season_for_month(1),  'January is Dimër');
t_eq('dimer',    season_for_month(2),  'February is Dimër');
t_eq('pranvere', season_for_month(3),  'March is Pranverë');
t_eq('pranvere', season_for_month(4),  'April is Pranverë');
t_eq('pranvere', season_for_month(5),  'May is Pranverë');
t_eq('vere',     season_for_month(6),  'June is Verë');
t_eq('vere',     season_for_month(7),  'July is Verë');
t_eq('vere',     season_for_month(8),  'August is Verë');
t_eq('vjeshte',  season_for_month(9),  'September is Vjeshtë');
t_eq('vjeshte',  season_for_month(10), 'October is Vjeshtë');
t_eq('vjeshte',  season_for_month(11), 'November is Vjeshtë');
t_eq('dimer',    season_for_month(12), 'December is Dimër');
t_eq('dimer',    season_for_month(0),  'month 0 clamps to a valid season');
t_eq('dimer',    season_for_month(13), 'month 13 clamps to a valid season');

echo "\nseason_hero\n";
// Build a throwaway asset root so the test never depends on real files.
$root = sys_get_temp_dir() . '/labbok_hero_' . bin2hex(random_bytes(4));
mkdir($root . '/assets/stock', 0777, true);
mkdir($root . '/assets/videos', 0777, true);

t_eq(['photo' => null, 'video' => null], season_hero('vere', $root),
     'no assets at all yields nulls');

file_put_contents($root . '/assets/videos/hero.mp4', 'x');
t_eq(['photo' => null, 'video' => 'assets/videos/hero.mp4'], season_hero('vere', $root),
     'falls back to the shared video');

file_put_contents($root . '/assets/stock/season-vere.jpg', 'x');
t_eq(['photo' => 'assets/stock/season-vere.jpg', 'video' => null], season_hero('vere', $root),
     'legacy season-<key>.jpg beats the video');

file_put_contents($root . '/assets/stock/hero-vere.jpg', 'x');
t_eq(['photo' => 'assets/stock/hero-vere.jpg', 'video' => null], season_hero('vere', $root),
     'hero-<key>.jpg wins over everything');

t_eq(['photo' => null, 'video' => null], season_hero('nosuchseason', $root),
     'unknown season key is rejected');
t_eq(['photo' => null, 'video' => null], season_hero('../../../etc/passwd', $root),
     'path traversal in the key is rejected');

// Clean up.
array_map('unlink', glob($root . '/assets/stock/*') ?: []);
array_map('unlink', glob($root . '/assets/videos/*') ?: []);
@rmdir($root . '/assets/stock'); @rmdir($root . '/assets/videos');
@rmdir($root . '/assets'); @rmdir($root);

t_done();
```

- [ ] **Step 3: Run the test to verify it fails**

```bash
cd labbok-store && php tests/season_test.php
```

Expected: `PHP Fatal error: Uncaught Error: Call to undefined function season_for_month()`

- [ ] **Step 4: Implement the helpers**

Append to `labbok-store/includes/helpers.php`, directly after the closing brace of `season_meta()`:

```php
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
```

- [ ] **Step 5: Run the test to verify it passes**

```bash
cd labbok-store && php tests/season_test.php
```

Expected: `20 passed, 0 failed`, exit code 0.

- [ ] **Step 6: Lint and commit**

```bash
cd labbok-store && php -l includes/helpers.php && php -l tests/lib.php && php -l tests/season_test.php
git add labbok-store/tests labbok-store/includes/helpers.php
git commit -m "feat(season): month→season mapping, override-aware current_season, hero asset resolution"
```

---

### Task 2: Season override in admin settings

**Files:**
- Modify: `labbok-store/admin/settings.php`

**Interfaces:**
- Consumes: `season_meta()`, `current_season()`, `season_for_month()` from Task 1; existing `setting()`, `set_setting()`, `audit_log()`
- Produces: the `season_override` setting row — `''` for automatic, otherwise a season key

- [ ] **Step 1: Extend the POST handler**

In `labbok-store/admin/settings.php`, after the `$CURRENCIES` definition (line 6), add:

```php
$SEASONS = season_meta();
```

Inside the `if ($_SERVER['REQUEST_METHOD'] === 'POST')` block, after the `$free` assignment (line 12), add:

```php
$seasonRaw = (string) ($_POST['season_override'] ?? '');
$season    = array_key_exists($seasonRaw, $SEASONS) ? $seasonRaw : '';
```

Add `'season_override' => setting('season_override', '')` to the `$before` array, `set_setting('season_override', $season);` alongside the other setters, and `'season_override' => $season` to the `$after` array.

- [ ] **Step 2: Add the form control**

After the currency `<div>` closes (before the `<hr class="border-line">` at line 58), insert:

```php
    <div>
      <label class="block text-sm mb-1">Homepage season</label>
      <select name="season_override" class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
        <option value="" <?= $seasonOverride === '' ? 'selected' : '' ?>>
          Automatic (currently <?= h($SEASONS[season_for_month((int) date('n'))]['label']) ?>)
        </option>
        <?php foreach ($SEASONS as $key => $meta): ?>
          <option value="<?= h($key) ?>" <?= $seasonOverride === $key ? 'selected' : '' ?>><?= h($meta['label']) ?></option>
        <?php endforeach; ?>
      </select>
      <p class="text-xs text-ink/40 mt-1">
        Controls the homepage hero image and headline. Leave on Automatic to follow the calendar;
        pin a season to launch a campaign early or preview one.
      </p>
    </div>
```

- [ ] **Step 3: Load the current value for rendering**

After the `$free = ...` line (line 35), add:

```php
$seasonOverride = (string) setting('season_override', '');
```

- [ ] **Step 4: Verify**

```bash
cd labbok-store && php -l admin/settings.php
```

Expected: `No syntax errors detected`.

Then, with XAMPP running, open `/labbok-store/admin/settings.php`, set the season to **Dimër**, save, and confirm the success flash plus the select retaining Dimër on reload. Check `admin/audit.php` shows an `update / settings / store` row containing `season_override`. Set it back to **Automatic** before moving on.

- [ ] **Step 5: Commit**

```bash
git add labbok-store/admin/settings.php
git commit -m "feat(admin): season override control on the settings page"
```

---

### Task 3: Header — transparent over hero, solid on scroll/hover/focus

**Files:**
- Modify: `labbok-store/partials/header.php`

**Interfaces:**
- Consumes: `$heroHeader` — an optional bool a page sets **before** requiring the header. Truthy means "this page starts with a full-bleed hero, so render transparent".
- Produces: `#siteTop` (fixed, 98px tall) and, on non-hero pages, a sibling 98px spacer. `.is-solid` is the state class; `.search-open` forces solid while the search panel is open.

This task touches the shared header, so it changes **every page on the site**. The verification step is not optional.

- [ ] **Step 1: Add the `nude` colour token**

In the `tailwind.config` block, in the `colors` object after the `sand` line, add:

```js
          nude:    '#e8ddd0',  // carousel band — one step deeper than sand
```

- [ ] **Step 2: Add the header/hero/carousel CSS**

Inside the existing `<style>` block, after the `.product-card:hover img` rule, add:

```css
    /* ── Fixed top stack: transparent over a hero, solid otherwise ── */
    #siteTop { --top-fg: #ffffff; }
    #siteTop.is-solid,
    #siteTop.search-open,
    #siteTop:hover,
    #siteTop:focus-within { --top-fg: #2a2118; }

    #siteTop .top-bg { opacity: 0; transition: opacity .3s ease; }
    #siteTop.is-solid .top-bg,
    #siteTop.search-open .top-bg,
    #siteTop:hover .top-bg,
    #siteTop:focus-within .top-bg { opacity: 1; }

    #siteTop .top-fg,
    #siteTop .nav-link { color: var(--top-fg); transition: color .3s ease; }
    #siteTop .top-line { background: var(--top-fg); transition: background .3s ease; }

    /* logo.webp is dark artwork; invert it to white while the bar is transparent */
    #siteTop .logo { filter: brightness(0) invert(1); transition: filter .3s ease; }
    #siteTop.is-solid .logo,
    #siteTop.search-open .logo,
    #siteTop:hover .logo,
    #siteTop:focus-within .logo { filter: none; }

    /* ── Hero ── */
    @keyframes heroDrift { from { transform: scale(1); } to { transform: scale(1.06); } }
    .hero-media { animation: heroDrift 22s ease-in-out infinite alternate; will-change: transform; }

    /* ── Featured carousel ── */
    #featuredTrack { scrollbar-width: none; -ms-overflow-style: none; scroll-snap-type: x mandatory; }
    #featuredTrack::-webkit-scrollbar { display: none; }

    @media (prefers-reduced-motion: reduce) {
      .hero-media { animation: none; }
      html { scroll-behavior: auto; }
    }
```

- [ ] **Step 3: Restructure the markup**

Replace everything from the `<!-- Announcement bar -->` comment through the opening `<header ...>` tag and its inner container (current lines 60–116) with:

```php
<?php $heroHeader = $heroHeader ?? false; ?>
<header id="siteTop" class="fixed top-0 inset-x-0 z-40<?= $heroHeader ? '' : ' is-solid' ?>">

  <!-- Announcement bar — text stays white in both states; only the clay plate fades in -->
  <div class="relative h-[38px] flex items-center justify-center px-4">
    <div class="top-bg absolute inset-0 bg-clay"></div>
    <p class="relative text-white/90 text-center text-[10px] sm:text-[11px] tracking-[0.16em] uppercase whitespace-nowrap overflow-hidden text-ellipsis">
      Transport falas për porositë mbi 5.000 L · Organike · Pa mizori · E çmuar ndërkombëtarisht
    </p>
  </div>

  <!-- Nav row -->
  <div class="relative h-[60px]">
    <div class="top-bg absolute inset-0 bg-white border-b border-line"></div>
    <div class="relative max-w-[1400px] mx-auto px-6 h-full flex items-center justify-between gap-4">

      <!-- Left: 3-line menu button opens the side drawer -->
      <div class="flex items-center">
        <button id="navToggle" aria-label="Menu" aria-controls="navDrawer" aria-expanded="false"
                class="flex items-center gap-2.5 group">
          <span class="flex flex-col justify-center gap-[5px] w-5">
            <span class="top-line block w-5 h-px transition-all"></span>
            <span class="top-line block w-5 h-px transition-all"></span>
            <span class="top-line block w-5 h-px transition-all"></span>
          </span>
          <span class="hidden sm:inline nav-link">Menu</span>
        </button>
      </div>

      <!-- Centre: Logo -->
      <a href="<?= url('/index.php') ?>" class="absolute left-1/2 -translate-x-1/2 whitespace-nowrap">
        <img src="<?= url('/assets/logo.webp') ?>" alt="LABBOK" class="logo h-8 w-auto">
      </a>

      <!-- Right: search + account + wishlist + cart -->
      <div class="flex items-center gap-5">
        <button type="button" id="searchToggle" aria-label="Kërko" aria-expanded="false" class="nav-link hidden sm:flex items-center">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
          </svg>
        </button>
        <?php if ($u): ?>
          <a href="<?= url('/account/index.php') ?>" class="nav-link hidden md:block">Llogaria</a>
          <a href="<?= url('/auth/logout.php') ?>" class="nav-link hidden md:block">Dil</a>
        <?php else: ?>
          <a href="<?= url('/auth/login.php') ?>" class="nav-link hidden md:block">Hyr</a>
        <?php endif; ?>
        <a href="<?= url('/wishlist.php') ?>" aria-label="Të preferuarat" class="nav-link flex items-center gap-1">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/>
          </svg>
          <?php if ($wc): ?>
            <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-gold text-white text-[9px] font-semibold"><?= $wc ?></span>
          <?php endif; ?>
        </a>
        <a href="<?= url('/cart.php') ?>" class="nav-link flex items-center gap-1">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>
          </svg>
          <?php if ($cc): ?>
            <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-ink text-white text-[9px] font-semibold"><?= $cc ?></span>
          <?php endif; ?>
        </a>
      </div>
    </div>
  </div>
```

The `<?php $cc = cart_count(); $wc = wishlist_count(); ?>` line stays where it is, above this block.

- [ ] **Step 4: Close the stack and add the spacer**

The search panel, drawer, overlay, and their scripts stay exactly where they are, and the closing `</header>` (line 342) stays a `</header>` — the element is renamed from `#siteHeader` to `#siteTop` and now wraps the announcement bar too, but it must remain a `<header>` so the banner landmark survives for screen readers. Immediately after it, insert:

```php
<?php if (!$heroHeader): ?>
  <div class="h-[98px]" aria-hidden="true"></div>
<?php endif; ?>
```

- [ ] **Step 5: Replace the scroll script**

Delete the hide-on-scroll IIFE (current lines 320–341 — the one referencing `siteHeader` and `-translate-y-full`) and replace it with:

```php
  <script>
    (function(){
      var top = document.getElementById('siteTop');
      if (!top || top.classList.contains('is-solid')) return; // non-hero pages are permanently solid
      var ticking = false;
      function sync(){
        top.classList.toggle('is-solid', window.scrollY > 60);
        ticking = false;
      }
      window.addEventListener('scroll', function(){
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(sync);
      }, { passive: true });
      sync(); // handle a reload partway down the page
    })();
  </script>
```

- [ ] **Step 6: Make the search panel force the solid state**

In the search IIFE, inside `function open()` add `document.getElementById('siteTop').classList.add('search-open');` and inside `function close()` add `document.getElementById('siteTop').classList.remove('search-open');`.

- [ ] **Step 7: Lint**

```bash
cd labbok-store && php -l partials/header.php
```

Expected: `No syntax errors detected`.

- [ ] **Step 8: Verify across the site**

Start the preview server (**port 5500** — 8000/8080/8088 are OS-reserved on this machine):

```bash
cd labbok-store && php -S localhost:5500
```

Check each of these pages for a correct **solid** header with no content hidden underneath and no double gap:
`/shop.php`, `/product.php?id=<any>`, `/cart.php`, `/checkout.php`, `/about.php`, `/contact.php`, `/track.php`, `/wishlist.php`, `/auth/login.php`, `/account/index.php`, `/admin/index.php`, `/admin/products.php`.

`index.php` will still look wrong at this point — it has no `$heroHeader` flag yet. That is expected and Task 4 fixes it.

- [ ] **Step 9: Commit**

```bash
git add labbok-store/partials/header.php
git commit -m "feat(header): fixed top stack, transparent over hero, solid on scroll/hover/focus"
```

---

### Task 4: Seasonal hero

**Files:**
- Modify: `labbok-store/index.php` (lines 136–145 and the hero `<section>` at 161–184)
- Create: `labbok-store/assets/stock/hero-pranvere.jpg`, `hero-vere.jpg`, `hero-vjeshte.jpg`, `hero-dimer.jpg`

**Interfaces:**
- Consumes: `current_season()`, `season_hero()`, `season_meta()` (Task 1); `$heroHeader` (Task 3)
- Produces: `$seasonKey` (string) and `$sMeta` (existing) for the rest of `index.php`

- [ ] **Step 1: Set up the hero variables**

In `index.php`, replace the `$seasonPhotos` block (lines 138–145) with:

```php
$seasonKey  = current_season();
$seasonInfo = $sMeta[$seasonKey];
$heroMedia  = season_hero($seasonKey);

// Season tiles further down still want a photo per season; reuse the same resolver.
$seasonPhotos = [];
foreach (array_keys($sMeta) as $k) {
    $seasonPhotos[$k] = season_hero($k)['photo'];
}

// Tell partials/header.php to render transparent over the hero — but only when
// there IS a hero. The !$schemaOk branch renders a plain notice on a white page,
// where a transparent bar would be white-on-white and effectively invisible.
$heroHeader = $schemaOk;
```

`$schemaOk` is computed further up (initialised at the top, set false in the `catch`), so it is already available here. Do **not** hardcode `true`.

`$sMeta = season_meta();` on line 136 stays as-is and must remain **above** this block.

- [ ] **Step 2: Replace the hero section**

Replace the whole hero `<section>` (lines 162–184) with:

```php
<!-- ══ 1) HERO — season-aware background, side-aligned type ══ -->
<section class="relative bg-ink overflow-hidden" style="height:92vh;min-height:620px;">
  <?php if ($heroMedia['photo']): ?>
    <img src="<?= h(img_url($heroMedia['photo'])) ?>" alt=""
         class="hero-media absolute inset-0 w-full h-full object-cover">
  <?php elseif ($heroMedia['video']): ?>
    <video class="hero-media absolute inset-0 w-full h-full object-cover"
           autoplay muted loop playsinline preload="auto"
           poster="<?= url('/assets/videos/hero-poster.jpg') ?>">
      <source src="<?= h(img_url($heroMedia['video'])) ?>" type="video/mp4">
    </video>
  <?php endif; ?>

  <!-- Directional scrim: dark under the type, clear over the photography -->
  <div class="absolute inset-0" style="background:linear-gradient(90deg,rgba(0,0,0,.55) 0%,rgba(0,0,0,.25) 45%,rgba(0,0,0,0) 75%);"></div>
  <div class="absolute inset-0" style="background:linear-gradient(180deg,rgba(0,0,0,.25) 0%,rgba(0,0,0,0) 30%,rgba(0,0,0,.35) 100%);"></div>

  <div class="relative h-full max-w-[1400px] mx-auto px-6 flex items-center" style="padding-top:98px;">
    <div class="max-w-xl text-white">
      <p class="text-[11px] uppercase tracking-[0.3em] text-white/75 mb-5">
        <?= h($seasonInfo['label']) ?> · <?= h($seasonInfo['tag']) ?>
      </p>
      <h1 class="font-serif font-light text-[clamp(2.6rem,6vw,5rem)] leading-[1.05] tracking-[-0.01em] mb-6">
        Lëkurë e pastër.<br><em class="italic">Natyrshëm e bukur.</em>
      </h1>
      <p class="text-white/80 text-[16px] md:text-[18px] max-w-md mb-10 font-light">
        Formula organike, punuar me dorë — rezultate që i sheh dhe i ndjen.
      </p>
      <div class="flex flex-wrap gap-3">
        <a href="<?= url('/shop.php?season=' . urlencode($seasonKey)) ?>"
           class="inline-block px-9 py-4 rounded-full bg-white text-ink text-[11px] uppercase tracking-[0.16em] font-semibold hover:bg-white/90 transition-colors">
          Koleksioni i <?= h($seasonInfo['label']) ?>
        </a>
        <a href="<?= url('/shop.php') ?>"
           class="inline-block px-9 py-4 rounded-full border border-white/70 text-white text-[11px] uppercase tracking-[0.16em] font-semibold hover:bg-white hover:text-ink transition-colors">
          Të gjitha produktet
        </a>
      </div>
    </div>
  </div>

  <div class="absolute bottom-7 left-1/2 -translate-x-1/2 text-white/70 animate-bounce">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.3" stroke="currentColor" class="w-5 h-5">
      <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7"/>
    </svg>
  </div>
</section>
```

The hero image is decorative — the headline carries the meaning — so `alt=""` is correct and deliberate. Do not "fix" it to a description.

- [ ] **Step 3: Produce the seasonal hero images**

The source PNGs are already in `labbok-store/assets/stock/`. Map them:

| Season | Source PNG | Output |
|---|---|---|
| `pranvere` | `Ethereal Close-Up of Botanical Bloom.png` | `hero-pranvere.jpg` |
| `vere` | `Intimate Close-up of Olive Branches.png` | `hero-vere.jpg` |
| `vjeshte` | `Close-Up of Autumn Leaves in Golden Light.png` | `hero-vjeshte.jpg` |
| `dimer` | `Full-Bleed Image of Frosted Branches.png` | `hero-dimer.jpg` |

Convert with whatever is available — ImageMagick if installed, otherwise the bundled PHP GD:

```bash
cd labbok-store/assets/stock
magick "Ethereal Close-Up of Botanical Bloom.png"        -resize 2400x -quality 82 hero-pranvere.jpg
magick "Intimate Close-up of Olive Branches.png"         -resize 2400x -quality 82 hero-vere.jpg
magick "Close-Up of Autumn Leaves in Golden Light.png"   -resize 2400x -quality 82 hero-vjeshte.jpg
magick "Full-Bleed Image of Frosted Branches.png"        -resize 2400x -quality 82 hero-dimer.jpg
```

If `magick` is not on PATH, use this one-off script instead (delete it afterwards):

```php
<?php
$map = [
  'Ethereal Close-Up of Botanical Bloom.png'      => 'hero-pranvere.jpg',
  'Intimate Close-up of Olive Branches.png'       => 'hero-vere.jpg',
  'Close-Up of Autumn Leaves in Golden Light.png' => 'hero-vjeshte.jpg',
  'Full-Bleed Image of Frosted Branches.png'      => 'hero-dimer.jpg',
];
foreach ($map as $src => $out) {
    $im = imagecreatefrompng(__DIR__ . '/' . $src);
    $w = imagesx($im); $h = imagesy($im);
    $nw = min(2400, $w); $nh = (int) round($h * ($nw / $w));
    $dst = imagecreatetruecolor($nw, $nh);
    imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagejpeg($dst, __DIR__ . '/' . $out, 82);
    echo "$out\n";
}
```

Each output should land well under 900 KB. If one is larger, drop quality to 75 and re-run.

- [ ] **Step 4: Verify all four seasons**

With the preview server running, set the season in `/admin/settings.php` to each of Pranverë, Verë, Vjeshtë, Dimër, reloading `/index.php` each time. Confirm the background photo, the eyebrow text, and the primary CTA target (`shop.php?season=…`) all change together.

Then confirm the header behaviour on the homepage specifically:
1. At the top of the page the bar is transparent with a **white** logo.
2. Hovering the bar turns it solid with the **dark** logo, then it reverts on mouse-out.
3. Pressing <kbd>Tab</kbd> into the nav turns it solid.
4. Scrolling past ~60px turns it solid and it **stays** solid (it must not hide on scroll-down).

Finally set the season back to **Automatic**.

- [ ] **Step 5: Commit**

```bash
cd labbok-store && php -l index.php
git add labbok-store/index.php "labbok-store/assets/stock/hero-*.jpg"
git commit -m "feat(hero): season-aware background with side-aligned slogan"
```

---

### Task 5: Featured carousel

**Files:**
- Create: `labbok-store/partials/product_carousel.php`
- Modify: `labbok-store/partials/product_card.php` (the `pt-4` block, line 27)
- Modify: `labbok-store/index.php` (query block ~lines 34–38; sections at 205–233, 277–316)

**Interfaces:**
- Consumes: `partials/product_card.php`; `$featured` (array of product rows) and `$wish` from `index.php`; the `nude` token and `#featuredTrack` CSS from Task 3
- Produces: `partials/product_carousel.php`, which expects `$items` (array) and optional `$wish` (array) in scope

- [ ] **Step 1: Add the category label to the product card**

In `labbok-store/partials/product_card.php`, immediately after `<div class="pt-4">` (line 27), insert:

```php
    <?php if (!empty($p['category_name'])): ?>
      <p class="text-[10px] uppercase tracking-[0.16em] text-ink/40 mb-1"><?= h($p['category_name']) ?></p>
    <?php endif; ?>
```

Every other caller omits `category_name`, so no other page changes appearance.

- [ ] **Step 2: Replace the four collection queries with one ranked query**

In `index.php`, replace the `$collQuery` closure and the four assignments (lines 27–38) with:

```php
    // ── Featured carousel ────────────────────────────────────────────────
    // One ranked query replaces the old New/Offers/Bundles/Exclusive grids.
    // rank 0 pins an Online Exclusive *bundle* to the first slot; if none
    // exists a plain exclusive leads instead. stock_qty > 0 hides sold-out
    // products from the homepage only — shop.php still lists them.
    $featured = db()->query(
        'SELECT p.id, p.name, p.price, p.old_price, p.is_on_offer, p.is_new,
                p.is_exclusive, p.is_bundle, p.stock_qty,
                c.name AS category_name,
                (SELECT url FROM ' . tbl('product_images') . ' i
                  WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img,
                CASE WHEN p.is_exclusive = 1 AND p.is_bundle = 1 THEN 0
                     WHEN p.is_exclusive = 1 THEN 1
                     WHEN p.is_bundle = 1    THEN 2
                     WHEN p.is_on_offer = 1 AND p.old_price IS NOT NULL THEN 3
                     WHEN p.is_new = 1       THEN 4
                     ELSE 5 END AS sort_rank
           FROM ' . tbl('products') . ' p
           LEFT JOIN ' . tbl('categories') . ' c ON c.id = p.category_id
          WHERE p.is_published = 1 AND p.stock_qty > 0
          ORDER BY sort_rank, p.created_at DESC
          LIMIT 12'
    )->fetchAll();
```

Also update the declaration on line 5 — replace `$icons = $shopByCategory = $seasons = $essentials = $concerns = [];` and the `$offers = $bundles = $exclusives = [];` line with:

```php
$featured = $shopByCategory = $seasons = $essentials = $concerns = [];
```

The alias is `sort_rank`, **not** `rank`: `RANK` is a reserved word in MySQL 8.0 and cannot be used as a bare identifier there. MariaDB (what XAMPP ships) would accept it, so this would pass locally and fail on a MySQL 8 host. Do not "simplify" it back to `rank`.

- [ ] **Step 3: Create the carousel partial**

Create `labbok-store/partials/product_carousel.php`:

```php
<?php
/**
 * Infinite featured-product carousel. Expects in scope:
 *   $items — product rows (id, name, price, old_price, is_on_offer, stock_qty,
 *            img, and optionally category_name / is_new / is_exclusive / is_bundle)
 *   $wish  — array of wishlisted product ids (optional)
 *
 * The track renders $items twice; the second pass is `inert` so the duplicate
 * cards are invisible to screen readers and unreachable by keyboard. Under five
 * items a loop reads as a glitch rather than a design, so it degrades to a grid.
 */
$wish  = $wish ?? [];
$items = array_values($items ?? []);
if (!$items) return;
$loop = count($items) >= 5;
?>
<section class="bg-nude py-20">
  <div class="max-w-[1400px] mx-auto px-6">
    <p class="text-center text-[11px] uppercase tracking-[0.3em] text-ink/40 mb-3">Të përzgjedhura</p>
    <h2 class="text-center font-serif font-light text-[clamp(1.8rem,3.5vw,2.6rem)] text-ink mb-12">Produktet tona</h2>

    <?php if (!$loop): ?>
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-10 max-w-4xl mx-auto">
        <?php foreach ($items as $p) require __DIR__ . '/product_card.php'; ?>
      </div>
    <?php else: ?>
      <div class="relative" id="featuredCarousel">
        <ul id="featuredTrack" class="flex gap-6 overflow-x-auto">
          <?php for ($pass = 0; $pass < 2; $pass++): ?>
            <?php foreach ($items as $p): ?>
              <li class="shrink-0 w-[78%] sm:w-[46%] lg:w-[23%]" style="scroll-snap-align:start;"
                  <?= $pass ? 'inert aria-hidden="true"' : '' ?>>
                <?php require __DIR__ . '/product_card.php'; ?>
              </li>
            <?php endforeach; ?>
          <?php endfor; ?>
        </ul>

        <button type="button" data-carousel="prev" aria-label="Produkti i mëparshëm"
                class="hidden md:flex absolute left-0 top-[38%] -translate-x-1/2 items-center justify-center w-11 h-11 rounded-full bg-white/90 text-ink shadow-md hover:bg-white transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
        </button>
        <button type="button" data-carousel="next" aria-label="Produkti tjetër"
                class="hidden md:flex absolute right-0 top-[38%] translate-x-1/2 items-center justify-center w-11 h-11 rounded-full bg-white/90 text-ink shadow-md hover:bg-white transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
        </button>
      </div>
    <?php endif; ?>

    <div class="text-center mt-14">
      <a href="<?= url('/shop.php') ?>"
         class="inline-block px-9 py-3 border border-ink/70 text-[11px] uppercase tracking-[0.18em] font-medium text-ink hover:bg-ink hover:text-white transition-colors rounded-full">
        Shiko të gjitha
      </a>
    </div>
  </div>
</section>

<?php if ($loop): ?>
<script>
  (function(){
    var wrap = document.getElementById('featuredCarousel');
    if (!wrap) return;
    var track = document.getElementById('featuredTrack');
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var paused = false;

    function half(){ return track.scrollWidth / 2; }
    function cardWidth(){
      var first = track.querySelector('li');
      return first ? first.getBoundingClientRect().width + 24 : 320; // 24 = gap-6
    }
    // Only ever wrap forwards: scrollLeft is 0 on load, so a backwards wrap here
    // would teleport the track before the visitor has touched it.
    function wrapForward(){
      var h = half();
      if (h > 0 && track.scrollLeft >= h) track.scrollLeft -= h;
    }
    function step(){
      if (!paused) { track.scrollLeft += 0.5; wrapForward(); }
      window.requestAnimationFrame(step);
    }

    track.addEventListener('scroll', wrapForward, { passive: true });

    var next = wrap.querySelector('[data-carousel="next"]');
    var prev = wrap.querySelector('[data-carousel="prev"]');
    if (next) next.addEventListener('click', function(){
      track.scrollBy({ left: cardWidth(), behavior: 'smooth' });
    });
    if (prev) prev.addEventListener('click', function(){
      // Jump a full set forward first so there is always room to scroll back into.
      if (track.scrollLeft < cardWidth()) track.scrollLeft += half();
      track.scrollBy({ left: -cardWidth(), behavior: 'smooth' });
    });

    ['mouseenter','focusin','touchstart'].forEach(function(ev){
      wrap.addEventListener(ev, function(){ paused = true; }, { passive: true });
    });
    ['mouseleave','focusout'].forEach(function(ev){
      wrap.addEventListener(ev, function(){ paused = false; }, { passive: true });
    });

    if (!reduce) window.requestAnimationFrame(step);
  })();
</script>
<?php endif; ?>
```

- [ ] **Step 4: Wire it into the homepage and delete the old grids**

In `index.php`, replace the **New Arrivals** section (lines 205–217) with:

```php
<!-- ══ 2) FEATURED — infinite carousel, Online Exclusive bundle first ══ -->
<?php $items = $featured; require __DIR__ . '/partials/product_carousel.php'; ?>
```

Then **delete** three sections outright:
- the Offers section (lines 219–233)
- the Bundles / Sets section (lines 277–289)
- the Online Exclusive section (lines 291–316)

Leave the seasonal collections section, the dark promo band, concerns, and categories untouched.

- [ ] **Step 5: Verify**

```bash
cd labbok-store && php -l index.php && php -l partials/product_carousel.php && php -l partials/product_card.php
```

Load `/index.php` and confirm:
1. The **first** card is an Online Exclusive bundle (or, failing that, an exclusive).
2. Each card shows its category above the name.
3. No sold-out product appears — cross-check against `/admin/products.php` sorted by stock.
4. The track auto-scrolls and wraps with no visible jump or snap-back.
5. Hovering pauses it; moving away resumes.
6. The arrows step one card, including backwards from the start.
7. Tab moves through each product **once**, never twice.
8. Section background is the nude beige `#e8ddd0`, distinct from the `sand` sections.

Then verify sold-out products are still reachable elsewhere: open `/shop.php` and confirm one is listed with a disabled "Shitur" button.

- [ ] **Step 6: Commit**

```bash
git add labbok-store/partials/product_carousel.php labbok-store/partials/product_card.php labbok-store/index.php
git commit -m "feat(home): single infinite featured carousel replacing four product grids"
```

---

### Task 6: Locations — schema and admin CRUD

**Files:**
- Create: `labbok-store/database/labbok_migration_2026_07b_locations.sql`
- Create: `labbok-store/admin/locations.php`
- Modify: `labbok-store/admin/_nav.php`

**Interfaces:**
- Consumes: `tbl()`, `uuid()`, `db()`, `audit_log()`, `require_role()`, `require_csrf()`, `csrf_field()`, `flash()`, `redirect()`, `can_manage_catalog()`
- Produces: table `labbok_locations` with columns `id, name, address, city, hours, phone, maps_url, photo, type, sort_order, is_active, created_at`; page `admin/locations.php`

- [ ] **Step 1: Write the migration**

Create `labbok-store/database/labbok_migration_2026_07b_locations.sql`:

```sql
-- ─────────────────────────────────────────────────────────────────────────
-- Migration 2026-07b — physical store locations for the "Na gjeni" section.
--
-- Idempotent: CREATE TABLE IF NOT EXISTS + INSERT ... SELECT guarded on an
-- empty table, so re-running never duplicates the seed row.
-- Import AFTER labbok_migration_2026_07.sql.
-- ─────────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `labbok_locations` (
  `id`         CHAR(36)     NOT NULL,
  `name`       VARCHAR(120) NOT NULL,
  `address`    VARCHAR(255) NOT NULL,
  `city`       VARCHAR(80)  NOT NULL DEFAULT '',
  `hours`      VARCHAR(160) NOT NULL DEFAULT '',
  `phone`      VARCHAR(40)           DEFAULT NULL,
  `maps_url`   VARCHAR(500)          DEFAULT NULL,
  `photo`      VARCHAR(255)          DEFAULT NULL,
  `type`       ENUM('store','pharmacy') NOT NULL DEFAULT 'store',
  `sort_order` INT          NOT NULL DEFAULT 0,
  `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_locations_active` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed the existing Tiranë store, matching the CONTACT_* constants in config.php.
INSERT INTO `labbok_locations`
  (`id`, `name`, `address`, `city`, `hours`, `phone`, `maps_url`, `photo`, `type`, `sort_order`, `is_active`)
SELECT UUID(),
       'LABBOK Tiranë',
       'Liqeni i Thatë',
       'Tiranë',
       'Hën–Sht 09:00–20:00',
       '+355 69 2750 364',
       'https://maps.google.com/?q=Liqeni%20i%20That%C3%AB%2C%20Tiran%C3%AB%2C%20Shqip%C3%ABri',
       'assets/stock/na-gjeni.jpg',
       'store', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `labbok_locations`);
```

- [ ] **Step 2: Import it**

```bash
"C:/xampp/mysql/bin/mysql" -u root labbok < labbok-store/database/labbok_migration_2026_07b_locations.sql
```

Confirm the seed landed:

```bash
"C:/xampp/mysql/bin/mysql" -u root labbok -e "SELECT name, city, photo FROM labbok_locations;"
```

Expected: one row, `LABBOK Tiranë | Tiranë | assets/stock/na-gjeni.jpg`.

Run the import a second time and re-check the count is still 1 — that proves the guard works.

- [ ] **Step 3: Create the admin page**

Create `labbok-store/admin/locations.php`:

```php
<?php
require __DIR__ . '/../app.php';
require_role(['admin', 'superadmin']);
require_csrf();

$dir = __DIR__ . '/../assets/stock/locations/';
if (!is_dir($dir)) { @mkdir($dir, 0775, true); }

$TYPES = ['store' => 'Store', 'pharmacy' => 'Pharmacy / stockist'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $id  = (string) ($_POST['id'] ?? '');

    if ($act === 'delete') {
        $row = db()->prepare('SELECT name FROM ' . tbl('locations') . ' WHERE id = ? LIMIT 1');
        $row->execute([$id]);
        if ($name = $row->fetchColumn()) {
            db()->prepare('DELETE FROM ' . tbl('locations') . ' WHERE id = ?')->execute([$id]);
            audit_log('delete', 'location', $id, ['name' => ['old' => $name, 'new' => null]]);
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
        'type'       => array_key_exists($_POST['type'] ?? '', $TYPES) ? $_POST['type'] : 'store',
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
    if (!empty($_FILES['photo']['name']) && ($_FILES['photo']['error'] ?? 1) === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($_FILES['photo']['tmp_name']);
        if (!isset($allowed[$mime])) {
            flash('Photo skipped — only JPG, PNG or WebP are accepted.', 'err');
        } elseif (($_FILES['photo']['size'] ?? 0) > 8 * 1024 * 1024) {
            flash('Photo skipped — 8MB maximum.', 'err');
        } else {
            $fname = 'loc-' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $dir . $fname)) {
                $photo = 'assets/stock/locations/' . $fname;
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
        flash('Location added.');

    } elseif ($act === 'update') {
        $cur = db()->prepare('SELECT * FROM ' . tbl('locations') . ' WHERE id = ? LIMIT 1');
        $cur->execute([$id]);
        if ($old = $cur->fetch()) {
            $photo = $photo ?? $old['photo']; // keep the existing photo when none was uploaded
            db()->prepare(
                'UPDATE ' . tbl('locations') .
                ' SET name=?, address=?, city=?, hours=?, phone=?, maps_url=?, photo=?, type=?, sort_order=?, is_active=?
                  WHERE id = ?'
            )->execute([
                $data['name'], $data['address'], $data['city'], $data['hours'], $data['phone'],
                $data['maps_url'], $photo, $data['type'], $data['sort_order'], $data['is_active'], $id,
            ]);
            $changes = diff_changes($old, $data + ['photo' => $photo],
                ['name','address','city','hours','phone','maps_url','photo','type','sort_order','is_active']);
            if ($changes) audit_log('update', 'location', $id, $changes);
            flash('Location saved.');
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
```

- [ ] **Step 4: Link it in the admin nav**

In `labbok-store/admin/_nav.php`, after the `categories.php` line, add:

```php
      if (can_manage_catalog()) $link('locations.php', 'Locations');
```

- [ ] **Step 5: Verify**

```bash
cd labbok-store && php -l admin/locations.php && php -l admin/_nav.php
```

In the browser at `/admin/locations.php`:
1. The seeded Tiranë row is listed with its photo.
2. Edit it, change the hours, save — the flash appears and the value persists.
3. Add a second location with a photo upload; confirm the file lands in `assets/stock/locations/`.
4. Try uploading a `.txt` renamed to `.jpg` — it must be rejected with the type error.
5. Enter `javascript:alert(1)` as the maps link and save — it must be stored as empty.
6. Delete the second location.
7. `/admin/audit.php` shows create, update, and delete rows for `location`.
8. Log in as a **sales** user and confirm `/admin/locations.php` is not reachable and the nav link is absent.

- [ ] **Step 6: Commit**

```bash
git add labbok-store/database/labbok_migration_2026_07b_locations.sql labbok-store/admin/locations.php labbok-store/admin/_nav.php
git commit -m "feat(locations): labbok_locations table and admin CRUD with photo upload"
```

---

### Task 7: Locations on the storefront

**Files:**
- Modify: `labbok-store/index.php` (query block; the "Na gjeni" section at lines 412–432)

**Interfaces:**
- Consumes: table `labbok_locations` (Task 6)
- Produces: `$locations` (array) in `index.php`; the section keeps `id="na-gjeni"` so the utility strip's `#na-gjeni` anchor still resolves

- [ ] **Step 1: Query the locations**

In `index.php`, inside the `try` block after the `$concerns` query, add:

```php
    $locations = db()->query(
        'SELECT name, address, city, hours, phone, maps_url, photo, type
           FROM ' . tbl('locations') . '
          WHERE is_active = 1 ORDER BY sort_order, name'
    )->fetchAll();
```

Add `$locations` to the declaration list on line 5:

```php
$featured = $shopByCategory = $seasons = $essentials = $concerns = $locations = [];
```

- [ ] **Step 2: Replace the section**

Replace the whole "Na gjeni" section (lines 412–432) with:

```php
<!-- ══ 5) WHERE TO FIND US — real photos, admin-managed ══ -->
<?php if ($locations): $single = count($locations) === 1; ?>
<section id="na-gjeni" class="bg-white py-20">
  <div class="max-w-[1400px] mx-auto px-6">
    <p class="text-center text-[11px] uppercase tracking-[0.3em] text-ink/40 mb-3">Na gjeni</p>
    <h2 class="text-center font-serif font-light text-[clamp(1.8rem,3.5vw,2.6rem)] text-ink mb-14">
      Ku të na gjeni
    </h2>

    <?php if ($single): $loc = $locations[0]; ?>
      <!-- One location: large split panel -->
      <div class="grid md:grid-cols-[1.15fr,1fr] gap-10 lg:gap-16 items-center">
        <div class="relative overflow-hidden bg-mist" style="aspect-ratio:4/3;">
          <?php if ($loc['photo']): ?>
            <img src="<?= h(img_url($loc['photo'])) ?>" alt="<?= h($loc['name']) ?>"
                 class="w-full h-full object-cover">
          <?php else: ?>
            <div class="absolute inset-0 flex items-center justify-center text-ink/25 font-serif text-2xl">LABBOK</div>
          <?php endif; ?>
        </div>
        <div>
          <?php if ($loc['type'] === 'pharmacy'): ?>
            <span class="inline-block mb-3 px-3 py-1 border border-line text-[10px] uppercase tracking-[0.14em] text-ink/50">Farmaci</span>
          <?php endif; ?>
          <h3 class="font-serif font-light text-[clamp(1.6rem,3vw,2.2rem)] text-ink mb-4"><?= h($loc['name']) ?></h3>
          <p class="text-[15px] text-ink/70 leading-relaxed mb-1">
            <?= h(trim($loc['address'] . ', ' . $loc['city'], ' ,')) ?>
          </p>
          <?php if ($loc['hours']): ?>
            <p class="text-[14px] text-ink/50 mb-1"><?= h($loc['hours']) ?></p>
          <?php endif; ?>
          <?php if ($loc['phone']): ?>
            <p class="text-[14px] text-ink/50 mb-6">
              <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $loc['phone'])) ?>" class="hover:text-ink transition-colors"><?= h($loc['phone']) ?></a>
            </p>
          <?php endif; ?>
          <div class="flex flex-wrap gap-3 mt-6">
            <?php if ($loc['maps_url']): ?>
              <a href="<?= h($loc['maps_url']) ?>" target="_blank" rel="noopener noreferrer"
                 class="inline-block px-8 py-3.5 rounded-full bg-ink text-white text-[11px] uppercase tracking-[0.14em] font-semibold hover:bg-goldink transition-colors">
                Shiko hartën
              </a>
            <?php endif; ?>
            <a href="<?= url('/shop.php') ?>"
               class="inline-block px-8 py-3.5 rounded-full border border-ink/70 text-ink text-[11px] uppercase tracking-[0.14em] font-semibold hover:bg-ink hover:text-white transition-colors">
              Blej online
            </a>
          </div>
        </div>
      </div>

    <?php else: ?>
      <!-- Two or more: card grid -->
      <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-8">
        <?php foreach ($locations as $loc): ?>
          <div class="group">
            <div class="relative overflow-hidden bg-mist mb-5" style="aspect-ratio:4/3;">
              <?php if ($loc['photo']): ?>
                <img src="<?= h(img_url($loc['photo'])) ?>" alt="<?= h($loc['name']) ?>"
                     class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
              <?php else: ?>
                <div class="absolute inset-0 flex items-center justify-center text-ink/25 font-serif text-2xl">LABBOK</div>
              <?php endif; ?>
              <?php if ($loc['type'] === 'pharmacy'): ?>
                <span class="absolute top-3 left-3 bg-white/90 px-2 py-1 text-ink text-[9px] uppercase tracking-[0.14em] font-semibold">Farmaci</span>
              <?php endif; ?>
            </div>
            <h3 class="text-[15px] font-medium text-ink mb-1"><?= h($loc['name']) ?></h3>
            <p class="text-[13px] text-ink/60 leading-relaxed"><?= h(trim($loc['address'] . ', ' . $loc['city'], ' ,')) ?></p>
            <?php if ($loc['hours']): ?><p class="text-[12px] text-ink/40 mt-1"><?= h($loc['hours']) ?></p><?php endif; ?>
            <?php if ($loc['phone']): ?>
              <p class="text-[12px] text-ink/40 mt-0.5">
                <a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $loc['phone'])) ?>" class="hover:text-ink transition-colors"><?= h($loc['phone']) ?></a>
              </p>
            <?php endif; ?>
            <?php if ($loc['maps_url']): ?>
              <a href="<?= h($loc['maps_url']) ?>" target="_blank" rel="noopener noreferrer"
                 class="inline-block mt-4 text-[11px] uppercase tracking-[0.14em] text-ink border-b border-ink/30 pb-0.5 hover:border-ink transition-colors">
                Shiko hartën
              </a>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <p class="text-center text-ink/45 text-[11px] uppercase tracking-[0.1em] mt-14">
      Na gjeni edhe online 24/7, ose në Instagram <?= h(INSTAGRAM_HANDLE) ?>
    </p>
  </div>
</section>
<?php endif; ?>
```

`rel="noopener noreferrer"` on the external map links is required — `target="_blank"` without it hands the destination page a handle on your window.

- [ ] **Step 3: Verify all three states**

```bash
cd labbok-store && php -l index.php
```

1. **One location** (current state): `/index.php#na-gjeni` shows the split panel with the Tiranë photo. The "Gjej dyqanin më të afërt" link in the utility strip still jumps here.
2. **Two locations**: add a second in the admin, reload — it becomes a card grid. Set its type to Pharmacy and confirm the Farmaci badge.
3. **Zero locations**: untick "Visible on the site" for every location, reload — the section disappears cleanly with no empty heading or stray whitespace.

Restore a single active Tiranë location afterwards.

- [ ] **Step 4: Commit**

```bash
git add labbok-store/index.php
git commit -m "feat(home): admin-managed store locations section with real photos"
```

---

### Task 8: Documentation and full-site verification

**Files:**
- Modify: `labbok-store/CLAUDE.md`

- [ ] **Step 1: Update the project docs**

In `labbok-store/CLAUDE.md`, in the **Key files** section, change the `database/` bullet so the import order ends with the new migration:

```markdown
- `database/` — import in order: `labbok_schema.sql`, `labbok_seed_catalog.sql`,
  `labbok_gr_seed.sql`, `labbok_concerns_seed.sql`, `labbok_migration_2026_07.sql`,
  then **`labbok_migration_2026_07b_locations.sql`** (store locations for the
  homepage "Na gjeni" section).
```

Add to **Key files**:

```markdown
- `partials/product_carousel.php` — the homepage featured carousel (infinite loop,
  in-stock only, Online Exclusive bundle pinned first).
- `admin/locations.php` — physical store locations shown in the homepage footer section.
- `tests/` — plain-PHP assertion scripts (no phpunit). Run: `php tests/season_test.php`.
```

Add a new subsection under **Conventions**:

```markdown
- **The homepage hero is season-aware.** `current_season()` follows the calendar
  unless the `season_override` setting pins it (Admin → Settings → Homepage season).
  Hero art is resolved by `season_hero()` from `assets/stock/hero-<season>.jpg`,
  falling back to `season-<season>.jpg` and finally `assets/videos/hero.mp4`.
- **`partials/header.php` renders a fixed 98px top stack.** Pages that open with a
  full-bleed hero set `$heroHeader = true;` *before* requiring it to get the
  transparent treatment; every other page gets a solid bar plus a 98px spacer.
  If you change either bar's height, change the spacer to match.
```

- [ ] **Step 2: Run the full check**

```bash
cd labbok-store
php tests/season_test.php
for f in index.php partials/header.php partials/product_card.php partials/product_carousel.php includes/helpers.php admin/settings.php admin/locations.php admin/_nav.php; do php -l "$f"; done
```

Expected: tests pass, every file reports `No syntax errors detected`.

- [ ] **Step 3: Walk the whole site**

With the preview server on port 5500, confirm no page regressed from the header change — header solid, nothing clipped under it, no double spacing:

`/index.php` · `/shop.php` · `/shop.php?season=dimer` · `/shop.php?offer=1` · `/product.php?id=<any>` · `/cart.php` · `/checkout.php` · `/wishlist.php` · `/track.php` · `/about.php` · `/contact.php` · `/auth/login.php` · `/auth/register.php` · `/account/index.php` · `/admin/index.php` · `/admin/products.php` · `/admin/orders.php` · `/admin/settings.php` · `/admin/locations.php`

Then check the homepage at mobile width (375px):
- the announcement text stays on one line (ellipsis rather than wrap — a second line would break the 98px assumption)
- the hero headline does not collide with the fixed bar
- carousel cards are ~78% wide and swipe freely
- the arrows are hidden below `md`

Finally, with **Reduce motion** enabled in the OS: no Ken Burns drift on the hero, and the carousel does not auto-scroll but arrows and swipe still work.

- [ ] **Step 4: Commit**

```bash
git add labbok-store/CLAUDE.md
git commit -m "docs: season-aware hero, fixed header contract, locations migration order"
```

---

## Self-Review

**Spec coverage** — every section maps to a task:

| Spec section | Task |
|---|---|
| §1 Season engine | 1 (helpers), 2 (admin override), 4 (assets) |
| §2 Header | 3 |
| §3 Hero section | 4 |
| §4 Featured carousel — data, loop, presentation, card change | 5 |
| §5 Where to Find Us — schema, admin, storefront | 6, 7 |
| Page order (four grids removed) | 5 Step 4 |
| Files touched | all tasks + 8 |
| Verification checklist | 8 Steps 2–3 |

**Placeholders:** none — every code step carries complete, runnable code.

**Type consistency:** `season_for_month(int): string`, `current_season(): string`, and `season_hero(string, ?string): array{photo:?string,video:?string}` are used identically in Tasks 1, 2, 4. `$heroHeader` is produced in Task 4 Step 1 and consumed in Task 3 Step 3. `$items` is the carousel partial's contract in Task 5 Step 3 and is what Step 4 passes. `$featured`, `$locations`, and the `category_name` column names match across Tasks 5 and 7.

**Known deviation from the spec, deliberate:** the spec's locations `id` was `INT PK AI`; this plan uses `CHAR(36)` UUIDs to match `labbok_concerns` and `labbok_products`. The spec has been corrected to agree.
