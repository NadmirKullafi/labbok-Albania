# CLAUDE.md — LABBOK Store

Context for Claude Code working on this project. Read `README.md` for full setup/run
instructions; this file captures the decisions, conventions, and constraints that
aren't obvious from the code alone.

## What this is
A self-hosted e-commerce app for the **LABBOK** skincare brand: storefront, customer
accounts + order tracking, a role-based admin back-office with audit logging, optional
2FA / reCAPTCHA / live chat / AI shopping assistant.

## Stack
- **PHP 8 (PDO)** + **MySQL/MariaDB** (phpMyAdmin) + **Tailwind via CDN** (no build step).
- Runs on **XAMPP** (Apache + MySQL) or any Apache + PHP 8 + MySQL host.
- No package manager needed to *run* it. Node.js is only used to *regenerate* the
  catalog seed (`scripts/`); the generated `.sql` is already committed.

## Conventions (follow these)
- **All DB tables are prefixed `labbok_`.** Never hardcode table names — use the
  `tbl('users')` helper, which returns `labbok_users`.
- Every page bootstraps via a single `require .../app.php` (loads config, db, helpers,
  auth, audit, totp, recaptcha).
- **Permissions are enforced in the PHP layer** (no DB-level rules). Use the `can_*()`
  helpers and `require_role()` in `includes/auth.php`.
- **Every data change must be written through `audit_log()`** (`includes/audit.php`).
- Forms use CSRF tokens (`csrf_field()` / `csrf_verify()`). Passwords use
  `password_hash()` (bcrypt).
- Config + secrets live in `config/config.php`. Integrations are **feature-flagged and
  off by default** — the site runs fine with blank keys.
- **The homepage hero background is `assets/videos/hero.mp4`** — one clip, every season,
  every width. It is 606x1080 **portrait**, so it is sharp on phones and upscaled ~2x
  (visibly soft) on desktop; replacing it with a landscape master is the single biggest
  win available on that section. Loading is deliberate: `preload="none"` plus a
  `data-src` swap on `window.load`, with `assets/videos/hero-poster.jpg` as the poster,
  so 8.4MB never competes with first paint. Under `prefers-reduced-motion` the video is
  never fetched at all and the poster is the hero.
- **The season still drives the hero *copy*** — eyebrow text and the primary CTA target —
  via `current_season()`, which follows the calendar unless the `season_override` setting
  pins it (Admin → Settings → Homepage season). `season_hero()` now serves only the
  "Bli sipas stinës" tiles, resolving `assets/stock/hero-<season>.{jpg,png,webp}` and
  falling back to `season-<season>.jpg`.
- **Typography is one light grotesque, no serif (premium-minimal / Aesop-BR look).** The
  storefront uses **Inter** for everything — both the Tailwind `sans` AND `serif` stacks point
  at it, so any legacy `font-serif` class renders the same font. The whole system lives in
  `partials/header.php`: the font link, the two stacks, and a `<style>` block that sets the
  base (`body { font-weight:400; letter-spacing:.015em }`) and turns display headings into
  **UPPERCASE + widely-tracked** via `h1.font-serif, h2.font-serif, …`. **Everything is weight
  400 (regular), not 300** — both body copy and the serif display headings. Light Inter (300)
  renders soft/grey under Windows greyscale AA, so crispness comes first; the airy premium feel
  is now carried by the wide `0.06em` tracking + uppercase, not thin weight. The `h1.font-serif`
  rule (specificity 0,1,1) also overrides the inline `font-light` still on the hero `<h1>`, so
  the whole system is set from these two places. A handful of non-heading body/data spots that
  carried an explicit `font-light` (hero subcopy, About intro, product-name + shop-title
  `font-sans` headings) were dropped to the 400 base too.
  Convention: **`font-serif` marks a display/marketing heading** (hero, section titles, page
  titles) → uppercase. **Dynamic data headings stay readable** (`font-sans`, not uppercase):
  product names (`product.php`, `product_card.php`) and the shop category/search title
  (`shop.php`). Admin is intentionally left on its own styling. Real Söhne (paid) can replace
  Inter by self-hosting it and putting it first in both stacks — that plus the font link is the
  only wiring.
- **The hero is a centred, bottom-anchored lockup: one headline + one underlined link.**
  "Vera është këtu" over "Koleksioni i Verës", nothing else — no eyebrow, no sub-copy, no
  pill buttons (matching the brand reference the owner supplied). Sizing is
  `clamp(1.3rem,2vw,1.9rem)` and the block is pinned with `padding-bottom:clamp(58px,9vh,120px)`,
  clamped rather than a bare `vh` so it never collides with the scroll cue on short viewports.
- **Hero type contrast is measured, not eyeballed.** The scrim is now ONE bottom-weighted
  gradient at every width (`.30 @0 → 0 @28% → .28 @50% → .80 @100%`). The old pair was
  breakpoint-aware and LEFT-weighted, which was right when the copy was left-aligned and
  vertically centred; once the lockup moved to bottom-centre that gradient protected empty
  frame instead of the text. Re-measured against 5 sampled video frames plus the poster,
  compositing the scrim per-pixel: worst case **6.54:1 at 390px, 8.15:1 at 1280px, 8.16:1 at
  1920px** against a 4.5:1 floor. A lighter clip broke this before — if you change the video,
  the scrim stops, the text position or its opacity, re-measure rather than eyeballing.
- **Season names need the genitive after "Koleksioni i …"** — `season_meta()` carries a `gen`
  key (`Verës`, `Pranverës`, `Vjeshtës`, `Dimrit`). Concatenating the plain `label` rendered
  "Koleksioni i Verë", which is not Albanian; both the hero and `shop.php`'s season title use
  `gen`.
- **The drawer menu is a two-pane rubric menu** (`partials/header.php`): top-level rubrics on
  the left, the selected rubric's links on the right, matching the brand reference. Rubrics
  are built in `$navGroups` — an entry with no `items` is a plain link, otherwise it opens
  its list in the second pane. Below `md` the track is twice the drawer width and slides, so
  a phone shows one pane at a time with a "Mbrapa" control and Escape steps back before it
  closes the drawer; from `md` up both panes are visible and the track never moves. The
  "Sipas shqetësimit" rubric is built from the SAME query the homepage tiles use (active
  concerns that have published products), wrapped in try/catch because the header renders on
  deployments that may predate the concerns migration — a missing table costs one rubric,
  not the site.
- **`partials/header.php` renders a fixed 98px top stack.** Pages that open with a
  full-bleed hero set a truthy `$heroHeader` *before* requiring it to get the
  transparent treatment; every other page gets a solid bar plus a 98px spacer.
  Set it to whether a hero is *actually* being rendered, not a bare `true` —
  `index.php` uses `$heroHeader = $schemaOk;` so the degraded "database not ready"
  page (no hero, white background) still gets a legible solid bar.
  If you change either bar's height, change the spacer to match.
- **Location photo cleanup is scoped to `assets/stock/locations/`.** Replacing or
  deleting a location's photo unlinks the old file only when it resolves (via
  `realpath()`) inside that uploads directory — shared/seeded assets like
  `assets/stock/na-gjeni.jpg` are protected and never deleted.
- **Out-of-stock products are hidden on the homepage only.** `index.php` filters to
  `stock_qty > 0`; `shop.php` still lists sold-out products, with a disabled
  "Shitur" button in place of "Shto në shportë".
- **NO product photo is AI-cleaned any more — every image is the brand's original
  photography.** An AI background-removal pass (cut out -> flat white -> synthetic ellipse
  shadow) was applied to the 58 primaries and then reverted at the brand's request: it read
  as flat and pasted-on, clipped product edges, and normalised every product to the same
  size with no shared baseline. The originals are professional studio shots that already
  carry real lighting, reflections and grounded shadows — 27 of the 58 were already on a
  near-white background, so the cutout was buying uniformity the photography mostly had.
  **Do not re-run a cutout over the catalogue.** `scripts/clean_product_photos.py` is kept
  only for one-off use on a genuinely unusable shot. The trade-off accepted here is that
  ~31 primaries have styled or coloured backgrounds, so the grid is less uniform than a
  pure white cutout grid — that was a deliberate choice in favour of depth and realism. The cutout works beautifully on plain
  product shots (a bottle/jar on a backdrop) but destroys art-directed ones — removing the
  skin an oil is dripping down, the tulle a bottle is wrapped in, or the models holding the
  product leaves floating fragments. All the commercial value is in the primaries (shop grid
  `assets/products-source/` holds the pristine originals (plus the 47 re-imported hi-res
  files) and is the source of truth for restoring any image.
- **"Bli sipas shqetësimit" mapping is generated, not hand-written.** The original seed put
  the same sets/bundles into nearly every concern (Hydration & Radiance Set in 7 of 8),
  tagged cleansers as "Mbushje" and lip balms as "Fortësim", and left 24 of 58 products
  untagged — so every concern page looked alike. The filter query in `shop.php` was never
  the problem. `scripts/draft_concern_mapping.py` now derives tags from each product's own
  name/description/ingredients (a name hit scores 6, a description mention 1; minimum 3, max
  3 concerns per product, max 12 products per concern) and emits
  `labbok_migration_2026_07d_concerns.sql`, which REPLACES the whole mapping and syncs
  the whole mapping. Review `database/concern-mapping-review.txt` (STRONG/ok/WEAK per tag)
  before applying a regenerated mapping.
- **Concern tiles are shown by DATA, not by a flag.** `index.php` tiles a concern only when
  it has at least one published product, so an empty concern simply does not appear and one
  that gains a product appears immediately. Do **not** hide empty concerns with
  `is_active = 0`: `admin/product-edit.php` lists only ACTIVE concerns in its picker, so a
  flag-hidden concern can never be given products and can never come back (that dead end
  shipped once, in migration 2026_07d, and 2026_07e undoes it). `is_active` remains for
  genuinely retiring a concern.
- **Assign concerns per product in Admin → Products → edit ("Skin concerns").** The picker
  already exists, writes through `audit_log()`, and is the intended way to curate this —
  the generator script is only a bulk first pass.
- **An unknown or inactive `?concern=` shows an empty result, never the whole catalogue.**
  `shop.php` used to skip the JOIN when the slug did not resolve, silently returning all 58
  products, which is indistinguishable from a broken filter (and is what a stale cached
  homepage tile produced after a concern was hidden).
- **The 108 product PNGs are stored as LOSSLESS WebP.** They were photographs saved as PNG
  (inherited from the Shopify mirror) and made up ~78% of all image weight at ~671 KB each.
  `scripts/png_to_webp_lossless.py` re-encodes them, decoding and comparing every result
  against its source before deleting the original — 72.2 MB -> 50.1 MB with **zero** quality
  loss (identical pixels, not a re-compression). It also emits the DB migration, because
  `labbok_product_images.url` stores the filename. Lossy WebP q92 would have saved 89%
  instead of 31%, but the brand chose the no-loss option; if that is ever revisited, the
  measured cost was RMS 0.94 (worst 1.94) against a ~6.0 visible threshold.
- **Product photos in `assets/products/` are AI-cleaned** (background removed → white
  background, auto-cropped to a centred square, soft contact shadow, gentle sharpen) via
  `scripts/clean_product_photos.py` (rembg / U2-Net). Products are cut out and recomposited
  only — never regenerated — so labels stay pixel-accurate. Filenames are unchanged, so the
  `labbok_product_images.url` rows still resolve with no DB edits. **9 prop/bundle/splash
  products keep their original marketing shots** (promo-flag bundles, splash serum shots,
  scattered oil vials, the gua-sha gift box) — those don't reduce cleanly to "product on
  white". **`--size` is a CAP, never a target — the pipeline must never upscale to a fixed
  size.** The first pass forced all 328 files to 1200px, which blew 240px gallery thumbs up
  5x into mush (250 of 328 were upscaled) while squashing genuinely large sources down and
  losing zoom detail. Frames are now built at the product's native resolution, downscaled
  only past `--size` (2000), with `--min-size` (700) as a floor for pathologically small
  sources — product.php swaps gallery images into the LARGE main viewer, so sub-100px output
  is not acceptable. Sharpening is scale-aware: a real unsharp pass when downscaling, a light
  one at native, and **none when upscaling** (it only carves halos into interpolated pixels).
  The contact shadow is an ellipse pooled at the product's base — offsetting the whole
  silhouette reads as a grey ghost of the bottle, not a shadow.
  **Gallery images were re-imported at full resolution.** `import-from-mirror.mjs` picks the
  gallery URL from the Shopify `srcset`, preferring an unsuffixed full-size URL but falling
  back to the FIRST candidate — the smallest variant — which left ~217 images under 700px
  (many at 240px). `scripts/find_hires_gallery_sources.py` re-establishes the lost mapping by
  perceptual hash (the importer renamed files to `<slug>-N.ext`) and finds the biggest copy in
  the local `labbokcy.com` / `labbok.gr` mirrors; 47 images were recovered, up to 16x (240px ->
  3840px). Always eyeball the matched pairs before applying, and keep OUR filename+extension —
  `labbok_product_images.url` references it. The remaining ~178 low-res images have no larger
  copy in the mirrors, so they cannot be sharpened without re-scraping the live site.
  Pre-cleanup originals are backed up in `assets/products-original/` (gitignored,
  also in git history); to roll a product back, copy its files from there over `products/`.
  To reprocess: `python scripts/clean_product_photos.py` (writes to `assets/products-clean/`,
  then swap in). Note: installing `rembg` pulls numpy 2.x — isolate it if the box also runs
  paddleocr/albumentations.

## Role model
`customer → sales → admin → superadmin`
- **sales**: create orders, update tracking, edit price/offers/stock (all tracked).
- **admin**: + create/delete products & categories, manage Sales accounts, view audit
  (but NOT Superadmin audit rows).
- **superadmin**: everything, incl. delete orders, manage all staff, see all audit.
- A "last Superadmin" guard prevents locking everyone out.

## Key files
- `config/config.php` — DB creds, `BASE_URL`, `labbok_` prefix, integration keys.
- `app.php` — single bootstrap include.
- `includes/auth.php` — role model + permission matrix.
- `includes/audit.php` — `audit_log()`.
- `install.php` — one-time first-Superadmin setup (self-disables afterward).
- `admin/` — back-office (products, categories, orders+tracking, users, audit, login activity).
- `database/` — import in order: `labbok_schema.sql`, `labbok_seed_catalog.sql`,
  `labbok_gr_seed.sql`, `labbok_concerns_seed.sql`, `labbok_migration_2026_07.sql`,
  **`labbok_migration_2026_07b_locations.sql`** (store locations for the homepage
  "Na gjeni" section), **`labbok_migration_2026_07c_webp.sql`**, then
  **`labbok_migration_2026_07d_concerns.sql`**.
  **The webp migration is not optional on a fresh install**: the two catalog seeds still
  INSERT 108 `assets/products/*.png` rows, and those files no longer exist — they were
  re-encoded as lossless WebP. The migration rewrites those URLs, so skipping it leaves
  108 broken images.
  **Always pass `--default-character-set=utf8mb4` when importing from the CLI:**
  ```
  C:/xampp/mysql/bin/mysql.exe -u root --default-character-set=utf8mb4 labbok < database/<file>.sql
  ```
  Without it the Windows client reads these UTF-8 files through the console codepage
  (CP437), so `ë` lands in the database as `├½` and `–` as `ÔÇô`. This silently corrupted
  the seeded Tiranë location once already, and 10 rows in `labbok_products` still carry
  the same damage from an earlier import.
- `partials/product_carousel.php` — the homepage featured carousel (infinite loop,
  in-stock only, Online Exclusive bundle pinned first).
- `admin/locations.php` — physical store locations shown in the homepage footer section.
- `tests/` — plain-PHP assertion scripts (no phpunit). Run: `php tests/season_test.php`
  (on the XAMPP dev box `php` is not on PATH — use `C:/xampp/php/php.exe`).

## Brand / data notes
- The real brand is **Labbok Cyprus** (labbokcy.com, a Shopify store by Apus Pharm Ltd,
  Cyprus). The catalog and brand copy were imported from the user's own mirror of that
  site — those assets are the user's and fine to use.
- **DO NOT** add or distribute **Biologique Recherche** assets — that is third-party IP.
  The storefront borrows BR's *layout style* only, with LABBOK's own cream/gold palette
  and Jost font.
- Keep `ANTHROPIC_API_KEY` **server-side only** — prefer the env var, never commit a key.
  The AI assistant is catalog-grounded and is a paid API; add rate limiting before any
  high-traffic launch.

## Current state
All six planned sub-projects (foundation, admin CRUD, audit/activity views, customer
accounts, security, storefront + chat/AI) are built and were verified running on
XAMPP 8.2. Known follow-ups: tidy a few product description/ingredient splits in admin,
import product image galleries (only primary images imported so far), and add a real
payment gateway (checkout is currently cash-on-delivery).
