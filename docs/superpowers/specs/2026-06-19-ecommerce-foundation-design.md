# LABBOK E-commerce — Foundation: Data, Roles & Audit (Design)

**Date:** 2026-06-19
**Status:** Approved (design)
**Sub-project:** #1 of 6 — the data/roles/audit backbone

---

## Context

LABBOK is an existing single-page skincare storefront (`index.html`, ~2,200 lines) styled
in the Biologique Recherche direction, already wired to **Supabase Auth** with a
login/register/reset modal, a static catalog in `products.js` (~1,900 lines), a basic
`admin-orders.html`, legal pages, and a Supabase edge function for order emails.

The larger goal is a full e-commerce system. That request decomposes into **six independent
subsystems**, each with its own spec → plan → implementation cycle:

1. **Foundation — data, roles, audit** *(this spec)*
2. Admin back-office (product/category CRUD, inventory, order management)
3. Audit & activity views (who-changed-what, login activity)
4. Customer accounts + order tracking
5. Security (admin 2FA via Supabase MFA, reCAPTCHA v3, login-activity tracking)
6. Storefront pages (Home/About/Shop/Product/Contact) + tawk.to chat + AI shopping assistant

**Architecture decision:** build on the existing **Supabase + static storefront** stack.
Supabase natively provides Auth + TOTP 2FA, Postgres Row-Level Security (for the role
model), database triggers (for audit), Storage (product images), and Edge Functions
(server logic). No rewrite. Decision recorded against alternatives (Next.js rewrite,
separate Node backend), both rejected as higher-cost for no foundational benefit here.

This sub-project is **database + policies + migration only** — no UI screens. It is the
backbone every later subsystem plugs into.

---

## Roles & permission model

One Supabase Auth system for everyone. A `profiles` row (linked to each auth user) carries
a `role`: `customer` → `sales` → `admin` → `superadmin`. Everyone self-registers as
`customer`. **Row-Level Security (RLS) enforces every rule at the database layer**, so a
tampered browser session cannot escalate privileges.

### Permission matrix

| Action | Customer | Sales | Admin | Superadmin |
|---|:---:|:---:|:---:|:---:|
| Browse shop, place own orders | ✅ | ✅ | ✅ | ✅ |
| Create order / record a sale | — | ✅ | ✅ | ✅ |
| Update order tracking/status | — | ✅ | ✅ | ✅ |
| Delete/cancel an order | — | — | ❌ | ✅ |
| Edit product price / offers / inventory *(tracked)* | — | ✅ | ✅ | ✅ |
| Create/delete products & categories | — | ❌ | ✅ | ✅ |
| View audit log — staff actions | — | — | ✅ | ✅ |
| View audit log — Superadmin's actions | — | — | ❌ | ✅ |
| Require 2FA at login | optional | ✅ | ✅ | ✅ |

### Role management rules

- **Superadmin** can create/promote/remove **Admins**, other **Superadmins**, and Sales.
- **Admin** can create and manage **Sales** accounts only. Admins cannot modify or remove
  anyone who is `admin` or `superadmin`.
- A guard prevents removing/demoting the **last remaining Superadmin**.

### Sales product-edit scope

Sales may `UPDATE` only these columns on an existing product: `price`, `old_price`,
`is_on_offer`, `offer_label`, `stock_qty`. They cannot edit name/description/images and
cannot create or delete products. Every change is captured by the audit log.

---

## Database schema

One auth system; `profiles.role` drives everything. All tables use `uuid` primary keys
(`gen_random_uuid()`) and `created_at` / `updated_at timestamptz` unless noted.

### `profiles` — extends `auth.users`
| Column | Type | Notes |
|---|---|---|
| `id` | uuid PK | FK → `auth.users(id)` on delete cascade |
| `email` | text | |
| `full_name` | text | |
| `role` | `user_role` enum | `customer` \| `sales` \| `admin` \| `superadmin`, default `customer` |
| `phone` | text | nullable |

### `categories`
| Column | Type | Notes |
|---|---|---|
| `id` | uuid PK | |
| `name` | text | |
| `slug` | text unique | |
| `description` | text | nullable |
| `sort_order` | int | default 0 |
| `is_active` | bool | default true |

### `products`
| Column | Type | Notes |
|---|---|---|
| `id` | uuid PK | |
| `legacy_id` | int | maps to current `products.js` id (nullable, unique) |
| `category_id` | uuid | FK → `categories(id)` (nullable) |
| `name` | text | |
| `slug` | text unique | |
| `description` | text | long-form "information" |
| `price` | numeric(10,2) | current / new price |
| `old_price` | numeric(10,2) | nullable, for strikethrough |
| `is_on_offer` | bool | default false |
| `offer_label` | text | nullable |
| `stock_qty` | int | default 0 — inventory lives here |
| `is_published` | bool | default true |

### `product_images`
| Column | Type | Notes |
|---|---|---|
| `id` | uuid PK | |
| `product_id` | uuid | FK → `products(id)` on delete cascade |
| `url` | text | Supabase Storage path |
| `alt` | text | nullable |
| `is_primary` | bool | default false |
| `sort_order` | int | default 0 |

### `orders`
| Column | Type | Notes |
|---|---|---|
| `id` | uuid PK | |
| `order_number` | text unique | human-readable |
| `customer_id` | uuid | FK → `profiles(id)`, nullable (guest) |
| `created_by` | uuid | FK → `profiles(id)`, null if self-serve; set if staff recorded it |
| `status` | `order_status` enum | `pending` \| `paid` \| `processing` \| `shipped` \| `delivered` \| `cancelled` |
| `subtotal` | numeric(10,2) | |
| `shipping` | numeric(10,2) | default 0 |
| `total` | numeric(10,2) | |
| `currency` | text | default `'EUR'` |
| `shipping_address` | jsonb | |

### `order_items`
| Column | Type | Notes |
|---|---|---|
| `id` | uuid PK | |
| `order_id` | uuid | FK → `orders(id)` on delete cascade |
| `product_id` | uuid | FK → `products(id)` |
| `name_snapshot` | text | product name at time of sale |
| `unit_price_snapshot` | numeric(10,2) | price at time of sale |
| `qty` | int | |

### `order_tracking` — status timeline (powers "track my order")
| Column | Type | Notes |
|---|---|---|
| `id` | uuid PK | |
| `order_id` | uuid | FK → `orders(id)` on delete cascade |
| `status` | `order_status` enum | |
| `carrier` | text | nullable |
| `tracking_number` | text | nullable |
| `note` | text | nullable |
| `updated_by` | uuid | FK → `profiles(id)` |

### `audit_log` — append-only
| Column | Type | Notes |
|---|---|---|
| `id` | uuid PK | |
| `actor_id` | uuid | FK → `profiles(id)`, nullable (system) |
| `actor_role` | `user_role` | snapshot of role at action time |
| `action` | text | `insert` \| `update` \| `delete` |
| `entity_type` | text | `product` \| `category` \| `order` \| `order_item` \| `order_tracking` \| `profile` |
| `entity_id` | uuid | affected row |
| `changes` | jsonb | field-level before/after diff |

### `login_activity`
| Column | Type | Notes |
|---|---|---|
| `id` | uuid PK | |
| `user_id` | uuid | FK → `profiles(id)` |
| `event` | text | `login` \| `logout` \| `failed` \| `2fa_challenge` |
| `ip` | inet | nullable |
| `user_agent` | text | nullable |

**Design choices:** stock is a column on `products` (every change captured by audit — no
separate inventory table yet, YAGNI); `order_items` snapshot name + price so historical
orders stay correct after later product edits; `order_tracking` is a separate timeline so
customers see the full journey, not just the latest status.

---

## RLS policy summary

A helper `current_role()` reads the caller's role from `profiles`. Notable policies:

- **`orders`**: a user reads/creates their own (`customer_id = auth.uid()`); Sales/Admin/SA
  create and read all; **only SA may `DELETE`** — Admins are blocked at the DB.
- **`products` / `categories`**: Sales `UPDATE` is restricted to the allowed columns
  (enforced by a column-checking trigger that rejects edits to other columns when
  `current_role() = 'sales'`); **only Admin/SA may `INSERT` / `DELETE`**.
- **`profiles` / roles**: a user edits their own basic info; **role changes follow the
  hierarchy** — Admin may only set a target to `sales` and may not modify `admin`/`superadmin`
  rows; only SA may grant/remove `admin`/`superadmin`. A trigger blocks removing/demoting the
  last SA.
- **`audit_log`**: Admin reads only rows where `actor_role <> 'superadmin'`; **SA reads all**.
  No `UPDATE` / `DELETE` for anyone — append-only.
- **`login_activity`**: a user reads their own rows; Admin/SA read all.

---

## Audit & activity logging

- A single trigger function `fn_audit()` attached to `products`, `categories`, `orders`,
  `order_items`, `order_tracking`, and `profiles` writes one `audit_log` row per
  INSERT/UPDATE/DELETE, capturing the **actor (`auth.uid()`), their role, and a field-level
  before/after JSON diff** (computed from `OLD`/`NEW`). "Who changed what" is answerable to
  the exact field.
- **`login_activity`** is written on sign-in / sign-out / failed attempts via a Supabase
  auth hook (Edge Function), giving the login-activity view.

---

## Migration & bootstrap

- A one-time migration script parses the existing **`products.js`** and seeds `products`
  (mapping name, slug, description, price, old_price, offer flags, images, and `legacy_id`),
  so the new admin CRUD operates on real data and the storefront keeps working.
- **First Superadmin** is created once by hand: promote your account via a SQL snippet in
  the Supabase dashboard (`update profiles set role='superadmin' where email=...`). No
  chicken-and-egg.

---

## Out of scope (later sub-projects)

Admin UI screens (#2), customer profile/tracking pages (#4), 2FA + reCAPTCHA v3 (#5),
tawk.to + AI assistant (#6). This sub-project delivers **only** the schema, RLS policies,
triggers, the audit/login backbone, and the product migration.

---

## Success criteria

- All tables, enums, RLS policies, and triggers apply cleanly to the Supabase project via
  SQL migration files.
- A user promoted to each role can perform exactly the actions in the matrix and is blocked
  from the rest — verified with test queries per role.
- Editing a product's price as `sales` succeeds and writes an audit row with a correct
  before/after diff; editing its name as `sales` is rejected.
- Deleting an order as `admin` is rejected; as `superadmin` it succeeds and is audited.
- An Admin querying `audit_log` sees no `superadmin` actor rows; an SA sees all.
- Existing `products.js` items appear as rows in `products` with images mapped.
