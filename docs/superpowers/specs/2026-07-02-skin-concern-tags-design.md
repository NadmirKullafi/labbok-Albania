# Skin-concern tags ("Shop by Concern") — design

## Problem

The homepage already has a "Bli sipas shqetësimit" (Shop by Concern) tile section
with 8 tiles and matching stock images, but every tile links to plain `/shop.php` —
there's no real product data behind any of them. The goal is to wire up an actual
many-to-many tagging system so each tile filters to the right products, and the
same tags are usable as a shop-page filter.

This is a different taxonomy from the existing `labbok_categories` table:
categories are product-type (Cleansers, Face Care, Eye Care, ...) and are
single-select per product. Concerns are skin-need based (Hydration, Anti-Aging,
...) and a product can carry several.

## Data model

Two new tables, following the existing `labbok_product_images` pattern:

```sql
CREATE TABLE labbok_concerns (
  id          CHAR(36)     NOT NULL,
  name        VARCHAR(120) NOT NULL,   -- Albanian label shown on tiles
  slug        VARCHAR(120) NOT NULL,
  image       VARCHAR(255) NOT NULL,   -- relative path under assets/stock/
  sort_order  INT          NOT NULL DEFAULT 0,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_concerns_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE labbok_product_concerns (
  product_id  CHAR(36) NOT NULL,
  concern_id  CHAR(36) NOT NULL,
  PRIMARY KEY (product_id, concern_id),
  CONSTRAINT fk_pc_product FOREIGN KEY (product_id) REFERENCES labbok_products(id) ON DELETE CASCADE,
  CONSTRAINT fk_pc_concern FOREIGN KEY (concern_id) REFERENCES labbok_concerns(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Rejected alternatives:**
- JSON column on `labbok_products` — can't be indexed/joined for "all products
  tagged Hydration" efficiently, breaks from the relational pattern used
  elsewhere in the schema.
- Reusing `labbok_categories` — categories are single-select and already drive
  the product-type sidebar; conflating the two taxonomies would break that filter.

## The 8 concern tiles

Reconciles 9 named concerns (Anti-Aging, Blemishes/Acne, Hydration, Skin Quality,
Sensitive Skin, Firmness, Plumpness, Pigmentation, Damage) down to the 8 existing
tile images by merging Blemishes/Acne into Damage.

| Concern (English)               | Albanian label      | Image                      | Slug        |
|----------------------------------|----------------------|-----------------------------|-------------|
| Hydration                        | Hidratim             | concern-hidratim.jpg        | `hidratim`  |
| Anti-Aging                       | Anti-Age             | concern-antiage.jpg         | `anti-age`  |
| Firming                          | Fortësim             | concern-fortesim.jpg        | `fortesim`  |
| Sensitivity                      | Lëkurë e ndjeshme    | concern-ndjeshme.jpg        | `ndjeshme`  |
| Pigmentation                     | Ton i njëtrajtshëm   | concern-ton.jpg             | `ton`       |
| Damage + Blemishes/Acne (merged) | Qetësues             | concern-qetesues.jpg        | `qetesues`  |
| Skin Quality                     | Shkëlqim             | concern-shkelqim.jpg        | `shkelqim`  |
| Plumpness                        | Mbushje *(renamed from "Pastrim")* | concern-pastrim.jpg | `mbushje`   |

## Product → concern assignments

Direct assignments (by product name, matched against the 58-product catalog):

- **Anti-Age**: Advance Antiaging Day Cream, Night Cream Enhanced Anti-Aging, Age
  Defense Mist Prebiotics Anti-aging, Nourishing Drops, Super Eye Lifting Serum,
  Eye Cream dark circles puffiness
- **Qetësues** (Damage + Blemishes/Acne): Cleansing Foam with anti-pollution
  filters, Prebiotic Micellar Water, 24h Oil Free Moisturizing Cream, Serum All
  Vitamins with Prebiotics, Energy Booster Mist, Green Face Mask
- **Hidratim**: Energy Booster Mist, 3 in 1 Milk Cleansing, Restorative Calendula
  Cream, Triple Hyaluronic Acid Serum, Day Cream Hydration and Glow, 24h Oil Free
  Moisturizing Cream, Eye Patches, Eye Cream dark circles puffiness, Labbokiss Lip
  Balm (both variants), Hydration & Radiance Set
- **Shkëlqim** (Skin Quality): 3 in 1 Milk Cleansing, Prebiotic Micellar Water,
  Serum All Vitamins with Prebiotics, Energy Booster Mist, Labbokiss Lip Balm
  (both variants), Eye Cream dark circles puffiness, Mineral Sunscreen 30 SPF,
  Green Face Mask
- **Lëkurë e ndjeshme** (Sensitivity): Prebiotic Micellar Water, Restorative
  Calendula Cream, Labbokiss Lip Balm (both variants), Eye Cream dark circles
  puffiness, Mineral Sunscreen 30 SPF
- **Fortësim** (Firming): Super Eye Lifting Serum, Advance Antiaging Day Cream,
  Night Cream Enhanced Anti-Aging, Eye Cream dark circles puffiness, Age Defense
  Mist Prebiotics Anti-aging, Labbokiss Lip Balm (both variants)
- **Mbushje** (Plumpness): 3 in 1 Milk Cleansing, Cleansing Foam with
  anti-pollution filters, Triple Hyaluronic Acid Serum, Labbokiss Lip Balm (both
  variants), Energy Booster Mist, EvenTone Peptides Lightening Serum, Mineral
  Sunscreen 30 SPF, Eye Cream dark circles puffiness, Super Eye Lifting Serum
- **Ton** (Pigmentation): EvenTone Peptides Lightening Serum, Skin Lightening
  Cream, Peptides Skin Lightening Combo Box, Lightening Cream + Tinted Mineral
  Sunscreen SPF 30

Ambiguous mappings resolved with best-guess (confirmed by user):
- "Green Musk" → Green Face Mask
- "Box Essentials Set" (Hydration protocol) → Hydration & Radiance Set
- "24h Cream spf" (Skin Quality) / "mask purple" → Mineral Sunscreen 30 SPF /
  Green Face Mask (no exact matches exist in the catalog)

### Bundle inheritance (static, computed once)

Bundles have no relational "contains these products" link in the schema — just a
text description. Tags below are the union of each bundle's actual described
components' tags, computed once and stored as normal rows (not a live link — if a
component product's tags change later, the bundle's tags do not auto-update).

| Bundle | Contains | Inherited tags |
|---|---|---|
| "Ultimate Cleansing" Bundle | Cleansing Foam + Exfoliating Gel | Qetësues, Mbushje |
| "Supreme Hydration" Bundle | same text as above (pre-existing data bug, not fixed here) | Qetësues, Mbushje |
| Eye Care Combo | Super Eye Lifting Serum + Eye Cream | Anti-Age, Fortësim, Mbushje, Hidratim, Shkëlqim, Lëkurë e ndjeshme |
| Guasha/Roller Beauty Box | tool, no skincare products | none |
| Hydra Booster Combo | 24h Moisturizing Cream + Triple Hyaluronic Acid Serum | Qetësues, Hidratim, Mbushje |
| Hydration & Radiance Set | 24h Moisturizing Cream + Eye Cream | Qetësues, Hidratim, Anti-Age, Shkëlqim, Lëkurë e ndjeshme, Fortësim, Mbushje |
| Lightening Cream + Tinted Sunscreen SPF 30 | Skin Lightening Cream + Mineral Sunscreen (Color) | Ton, Shkëlqim, Lëkurë e ndjeshme, Mbushje |
| Peptides Skin Lightening Combo Box | already in Ton list directly | Ton |
| Premium Anti-Aging Bundle | Anti-Aging Day Cream + Night Cream | Anti-Age, Fortësim |
| Advanced Antiaging Combo | Day Cream + presumed Night Cream (DB description is truncated mid-sentence, pre-existing data issue) | Anti-Age, Fortësim |
| Summer Essentials Set | Cleansing Foam + Hyaluronic Serum + SPF30 + Calendula After-Sun | Qetësues, Mbushje, Hidratim, Shkëlqim, Lëkurë e ndjeshme |
| Summer Glow Set | Energy Mist + Pure All Vitamin Serum + SPF30 Tint | Qetësues, Hidratim, Shkëlqim, Mbushje, Lëkurë e ndjeshme |
| Tinted Sunscreen SPF 30 + Cleansing Foam | Mineral Sunscreen (Color) + Cleansing Foam | Shkëlqim, Lëkurë e ndjeshme, Mbushje, Qetësues |

Products not mentioned in any list above (Exfoliating Gel, most Body Care,
Essential Oils, Masks other than Green Face Mask, etc.) get no concern tags —
they simply won't appear when filtering by concern, which is expected.

## Implementation surfaces

- **`database/labbok_concerns_seed.sql`** (new): creates the 2 tables, inserts
  the 8 concern rows, inserts all product↔concern pairs above.
- **`admin/product-edit.php`**: add a checkbox group (8 concerns) beside the
  existing category dropdown; save to `labbok_product_concerns`; `audit_log()`
  on change, matching the existing admin edit pattern.
- **`shop.php`**: add `?concern=<slug>` filter alongside the existing `?cat=`
  filter (joins through `labbok_product_concerns`); both filters can combine.
- **`index.php`**: replace the hardcoded `$concerns` PHP array with a query
  against `labbok_concerns`; tile links change from `shop.php` to
  `shop.php?concern=<slug>`.

## Out of scope

- Fixing the two pre-existing data issues in the bundle seed data (Supreme
  Hydration Bundle's copy-pasted description, Advanced Antiaging Combo's
  truncated description).
- Live/dynamic bundle tag inheritance (would require a proper bundle-composition
  table — separate feature if ever needed).
- Pigmentation and Damage tile content was not present in the user's original
  concern list; the Pigmentation product list is a first-pass proposal and may
  need adjustment after review.
