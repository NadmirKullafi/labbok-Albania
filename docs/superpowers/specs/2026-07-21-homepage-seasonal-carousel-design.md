# Homepage rebuild — seasonal hero, featured carousel, store locations

**Date:** 2026-07-21
**Status:** approved
**Scope:** `labbok-store/` storefront homepage + shared header, plus one new admin page and one migration.

## Goal

Rebuild the LABBOK homepage as a premium, modern storefront page: an animated
transparent-to-solid sticky navbar, a hero whose background changes with the season,
a single infinite featured-product carousel, and a real "Where to Find Us" section
backed by admin-managed store data.

This replaces the current homepage structure, which shows a fixed video hero with
centred type and four near-identical product grids.

## Non-goals

- No payment gateway work (checkout stays cash-on-delivery).
- No changes to `shop.php` filtering, search, or product pages beyond the shared
  header and the one optional product-card line described below.
- No new seasonal *video* production. Seasonal photography only.
- No redesign of the concerns or category sections — they stay as built.

## Page order (final)

1. Hero — seasonal background, side-aligned slogan
2. Utility strip — search / "find nearest store" (unchanged)
3. **Featured carousel** — infinite loop, nude beige band
4. Shop by skin concern (unchanged)
5. Shop by category (unchanged)
6. Shop by season — four tiles (unchanged; the hero links into it)
7. Dark promo band — essentials set / shipping (unchanged)
8. **Where to Find Us** — location cards with real photos
9. Footer (unchanged)

The existing New Arrivals, Offers, Bundles, and Online Exclusive grids are **removed**
and their products flow into the single carousel at position 3. The collection pages
(`shop.php?new=1`, `?offer=1`, `?bundle=1`, `?exclusive=1`) remain reachable from the
side drawer, so no destination is orphaned.

## 1. Season engine

New helpers in `includes/helpers.php`, alongside the existing `season_meta()` and
`season_category_map()`:

```php
current_season(): string          // 'pranvere' | 'vere' | 'vjeshte' | 'dimer'
season_hero(string $key): array   // ['photo' => ?string, 'video' => ?string]
```

**`current_season()`** reads `setting('season_override')`. If that value is one of the
four season keys it wins; otherwise the season is derived from the server month:

| Months | Season |
|---|---|
| Mar–May | `pranvere` |
| Jun–Aug | `vere` |
| Sep–Nov | `vjeshte` |
| Dec–Feb | `dimer` |

**`season_hero()`** resolves the background by probing, in order:

1. `assets/stock/hero-<key>.jpg`
2. `assets/stock/hero-<key>.png`
3. `assets/stock/season-<key>.jpg` (these already exist)
4. `assets/videos/hero.mp4` — returned as `video`, used only when no photo is found

Because step 3 already exists on disk, the seasonal hero renders correctly the moment
the code lands, with no asset work required.

**Assets.** The botanical PNGs already added under `assets/stock/` are promoted into
the `hero-<key>` slots: botanical bloom → `pranvere`, olive branches / Mediterranean
herbs → `vere`, autumn leaves → `vjeshte`, frosted branches → `dimer`. Files are
resized and re-encoded as JPEG for weight; the source PNGs stay in place.

**Admin.** `admin/settings.php` gains a **Sezoni** select: "Automatik" (writes an empty
`season_override`) plus the four seasons. Written through the existing
`set_setting()` helper and recorded with `audit_log()` like every other setting.

## 2. Header — transparent over hero, solid on scroll or hover

`partials/header.php` currently renders the announcement bar and a `sticky` white
header, plus a script that hides the header on scroll-down. That hide-on-scroll
behaviour is **removed** — it directly contradicts "solid when scrolling down".

The announcement bar and nav are wrapped in a single `#siteTop` block with
`position: fixed` and a **fixed 98px height** (38px announcement + 60px nav). The
announcement text is constrained to one line (`whitespace-nowrap overflow-hidden`)
so the height is deterministic. Pages that are not hero pages render a static 98px
spacer, giving zero cumulative layout shift.

State is carried by a single class plus CSS custom properties:

```css
#siteTop { --top-fg: #fff; }
#siteTop.is-solid,
#siteTop:hover,
#siteTop:focus-within { --top-fg: #2a2118; }

#siteTop .top-bg { opacity: 0; transition: opacity .3s; }
#siteTop.is-solid .top-bg,
#siteTop:hover .top-bg,
#siteTop:focus-within .top-bg { opacity: 1; }

#siteTop .logo { filter: brightness(0) invert(1); transition: filter .3s; }
#siteTop.is-solid .logo,
#siteTop:hover .logo { filter: none; }
```

All nav text, icons, and the hamburger rules take `color: var(--top-fg)` /
`background: var(--top-fg)`. `logo.webp` inverts to white via CSS filter — no second
asset needed.

`:focus-within` is included deliberately: with only `:hover`, a keyboard user tabbing
into the nav would be navigating invisible white-on-photo links.

**Page flag.** `index.php` sets `$heroHeader = true;` before requiring the header.
Every other page leaves it unset, and the header renders `is-solid` server-side so
there is no transparent flash on load.

**JS.** One passive scroll listener, rAF-throttled, toggling `.is-solid` at
`scrollY > 60`. It is a no-op on non-hero pages.

## 3. Hero section

- Full-bleed `<img>` at 92vh (`min-height: 620px`), `object-cover`.
- Slow Ken Burns drift: `scale(1) → scale(1.06)` over 22s, `ease-in-out`,
  `alternate`. Disabled entirely under `prefers-reduced-motion: reduce`.
- Directional scrim for legibility against left-aligned type:
  `linear-gradient(90deg, rgba(0,0,0,.55) 0%, rgba(0,0,0,.25) 45%, transparent 75%)`,
  plus a soft bottom vignette.
- Content block: `max-w-[1400px] mx-auto px-6`, inner `max-w-xl`, left-aligned,
  `padding-top: 98px` to clear the fixed header.
- Copy is season-driven — eyebrow from `season_meta()[$key]['tag']`, then the slogan,
  then two CTAs:
  - primary → `shop.php?season=<key>` (the hero-into-tiles link)
  - secondary → `shop.php`
- If `season_hero()` returns only a video, a `<video autoplay muted loop playsinline>`
  renders in place of the `<img>` with identical scrim and layout.

## 4. Featured carousel

### Data

One query, priority-ranked, published and in stock only:

```sql
SELECT p.id, p.name, p.price, p.old_price, p.is_on_offer, p.is_new,
       p.is_exclusive, p.is_bundle, p.stock_qty,
       c.name AS category_name,
       (SELECT url FROM <product_images> i
         WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img,
       CASE WHEN p.is_exclusive = 1 AND p.is_bundle = 1 THEN 0
            WHEN p.is_exclusive = 1 THEN 1
            WHEN p.is_bundle = 1    THEN 2
            WHEN p.is_on_offer = 1 AND p.old_price IS NOT NULL THEN 3
            WHEN p.is_new = 1       THEN 4
            ELSE 5 END AS rank
  FROM <products> p
  LEFT JOIN <categories> c ON c.id = p.category_id
 WHERE p.is_published = 1 AND p.stock_qty > 0
 ORDER BY rank, p.created_at DESC
 LIMIT 12
```

Rank 0 implements "the first item must be an Online Exclusive bundle". If no product
is both exclusive and a bundle, a plain exclusive (rank 1) takes the lead slot.

`stock_qty > 0` is the "hide Out of Stock completely" rule. It is scoped to the
homepage only — `shop.php`, search, and product pages keep showing sold-out items with
the existing disabled "Shitur" button, preserving SEO and inbound links.

### Loop mechanic

The track renders the item list **twice**; the duplicate set carries `aria-hidden="true"`
and `tabindex="-1"` on its focusables so screen readers and keyboard navigation see
each product once.

The track is a native `overflow-x: auto` scroller with `scroll-snap-type: x mandatory`.
A rAF loop advances `scrollLeft`; when it passes `scrollWidth / 2` it subtracts
`scrollWidth / 2`, producing a seamless wrap with no visible jump.

Because scrolling is native:

- touch swipe and trackpad gestures work with no extra code
- prev/next arrows are just `scrollBy({ left: ±cardWidth, behavior: 'smooth' })`
- the section is fully usable with JavaScript disabled

Autoplay pauses on `mouseenter` and on `focusin`, resumes on leave/blur, and does not
start at all under `prefers-reduced-motion: reduce` — arrows and manual scrolling stay
available in that case.

**Degradation:** with fewer than 5 in-stock products the section renders a centred
static grid instead, since a loop needs enough items to read as continuous.

### Presentation

- Band background: new Tailwind token `nude: #e8ddd0` — deeper than the existing
  `sand: #f3ede3` so the carousel reads as a distinct band between white sections.
- Cards reuse `partials/product_card.php` inside
  `<li class="snap-start shrink-0 w-[78%] sm:w-[46%] lg:w-[23%]">`.
- Section-level CTA at the end: "Shiko të gjitha" → `shop.php`.

### Product card change

`partials/product_card.php` gains exactly one optional element: when
`$p['category_name']` is set, a small uppercase category label renders above the
product name. Every other caller omits that key, so no other page changes.

## 5. Where to Find Us

### Schema

New migration `database/labbok_migration_2026_07b_locations.sql` creating
`labbok_locations`:

| Column | Type | Notes |
|---|---|---|
| `id` | CHAR(36) PK | UUID, matching `labbok_concerns` / `labbok_products` convention |
| `name` | VARCHAR(120) | e.g. "LABBOK Tiranë" |
| `address` | VARCHAR(255) | |
| `city` | VARCHAR(80) | |
| `hours` | VARCHAR(160) | free text, e.g. "Hën–Sht 09:00–20:00" |
| `phone` | VARCHAR(40) | nullable |
| `maps_url` | VARCHAR(500) | nullable |
| `photo` | VARCHAR(255) | nullable, path under `assets/` |
| `type` | ENUM('store','pharmacy') | default `store` |
| `sort_order` | INT | default 0 |
| `is_active` | TINYINT(1) | default 1 |
| `created_at` | DATETIME | |

Seeded with the existing Tiranë store from the `CONTACT_*` constants, `photo` set to
`assets/stock/na-gjeni.jpg`.

Added to the documented import order in `CLAUDE.md`, after
`labbok_migration_2026_07.sql`.

### Admin

New `admin/locations.php`, following the conventions in `admin/products.php`:

- `require_role()` gated to the same level that governs categories (admin + superadmin)
- CSRF on every form via `csrf_field()` / `csrf_verify()`
- every create/update/delete written through `audit_log()`
- single-image upload to `assets/stock/locations/`, validated with `finfo` against an
  image allowlist, reusing the product image-manager validation approach
- linked from the admin nav

### Storefront

The section queries active locations ordered by `sort_order`, then renders adaptively:

- **one** location → split layout: large photo on one side; name, address, hours,
  phone, and a maps button on the other
- **two or more** → responsive card grid, each card showing photo, name, address,
  hours, and a maps link; `type` renders as a small badge (Dyqan / Farmaci)
- a location with no photo gets a neutral tonal placeholder rather than a broken image
- **zero** active locations → the section hides entirely, matching how the empty
  collection rows already behave

It keeps `id="na-gjeni"` so the existing utility-strip anchor still resolves.

## Files touched

| File | Change |
|---|---|
| `includes/helpers.php` | add `current_season()`, `season_hero()` |
| `partials/header.php` | fixed top stack, transparency states, remove hide-on-scroll |
| `partials/product_card.php` | optional category line |
| `index.php` | new hero, carousel replacing four grids, locations section |
| `admin/settings.php` | season override select |
| `admin/locations.php` | **new** — locations CRUD |
| `database/labbok_migration_2026_07b_locations.sql` | **new** |
| `assets/stock/hero-*.jpg` | **new** — from the existing botanical PNGs |
| `CLAUDE.md` | import order + homepage/season notes |

## Risks

- **The header change touches every page**, storefront and admin. A verification pass
  over shop, product, cart, checkout, account, and admin is part of the work, not a
  follow-up. The fixed-height spacer is the specific thing to check for layout shift.
- **Removing four grids removes homepage entry points** to the offer/bundle/new
  collections. Mitigated by the side drawer, which already links all four.
- **`stock_qty > 0` can empty the carousel** if inventory is not maintained. The
  under-5-products fallback and the section's own empty guard cover this.

## Verification

- All touched PHP files lint clean (`php -l`).
- Homepage renders at each of the four seasons via the `season_override` setting.
- Header: transparent at top of homepage, solid on scroll past 60px, solid on hover,
  solid on keyboard focus, permanently solid on every other page.
- Carousel: exclusive bundle first, no sold-out products present, loop wraps with no
  visual jump, pauses on hover and focus, arrows work, swipe works.
- Locations: renders correctly at zero, one, and two rows.
- Reduced-motion: no Ken Burns drift, no carousel autoplay.
- Verified over HTTP on the local PHP preview (port 5500) before hand-off.
