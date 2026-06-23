# LABBOK Store — PHP + MySQL + Tailwind

A self-hosted e-commerce foundation: storefront, customer accounts, and a
role-based admin with audit logging. Built with plain PHP (PDO), MySQL/MariaDB
(phpMyAdmin), and Tailwind (via CDN — no build step). All tables are prefixed
`labbok_`.

Built so far:
- **#1 foundation** — database, auth, role model, audit/login logging
- **#2 admin back-office** — products, categories, orders + tracking, staff/role
  management, audit log, login activity, contact messages inbox
- **#4 storefront + accounts** — Home, Shop (category filter), Product, Cart,
  Checkout, About, Contact, public order tracking, customer profile + orders
- **#5 security** — admin/customer **2FA (TOTP)**, **reCAPTCHA v3** on auth /
  checkout / contact forms (auto-disabled until you add keys)
- **#6 chat & AI** — **tawk.to** live chat + a **Claude-powered shopping
  assistant** (catalog-grounded), both feature-flagged via config

---

## Requirements

- **XAMPP** (or any Apache + PHP 8.0+ + MySQL/MariaDB).
- That's it for running. (Node.js is only needed to *regenerate* the catalog
  seed; the generated `.sql` is already included.)

## Setup (≈5 minutes)

1. **Copy the project** into your web root so it's served at
   `http://localhost/labbok-store/`
   (in XAMPP that's `C:\xampp\htdocs\labbok-store`).
   > If you use a different folder name or the web root, update `BASE_URL` in
   > `config/config.php`.

2. **Start** Apache and MySQL from the XAMPP control panel.

3. **Create the database & tables.** Open `http://localhost/phpmyadmin` →
   **Import** → choose `database/labbok_schema.sql` → **Go**.
   This creates the `labbok` database and every `labbok_` table.

4. **Load the catalogue.** Import these two the same way, in order:
   - `database/labbok_seed_catalog.sql` — core Labbok Cyprus products
   - `database/labbok_gr_seed.sql` — extra Labbok Greece lines (body care,
     aromatherapy, lip care, masks). Together: **58 products, 12 categories**.

5. **Check the DB credentials** in `config/config.php` match your MySQL
   (XAMPP default is user `root`, empty password — already set).

6. **Create the first Superadmin.** Visit
   `http://localhost/labbok-store/install.php`, fill the form. This page
   disables itself once a Superadmin exists.

7. Done. Visit `http://localhost/labbok-store/` for the storefront,
   `…/admin/index.php` for the dashboard.

## Roles

| Role | Can do |
|---|---|
| **customer** | Browse, register/sign in, see own orders & tracking |
| **sales** | + create orders, update tracking, edit price/offers/stock *(tracked)* |
| **admin** | + create/delete products & categories, manage Sales accounts, view audit (except Superadmin actions) |
| **superadmin** | Everything: delete orders, manage all staff, see all audit |

Permissions are enforced in `includes/auth.php` (the `can_*()` helpers and
`require_role()`), and every change should be written through `audit_log()`.

## Project layout

```
labbok-store/
  config/      config.php (creds, BASE_URL, labbok_ prefix), db.php (PDO)
  includes/    helpers.php, auth.php (roles + permission matrix), audit.php
  partials/    header.php, footer.php (Tailwind layout)
  auth/        login.php, register.php, logout.php
  account/     index.php (profile + my orders + tracking)
  admin/       index.php (dashboard), _nav.php, products.php, product-edit.php,
               categories.php, orders.php, order-view.php, order-create.php,
               users.php, audit.php, login-activity.php
  database/    labbok_schema.sql, labbok_seed_catalog.sql
  scripts/     generate-mysql-seed.mjs (regenerate the seed from ../products.js)
  app.php      single bootstrap include
  install.php  one-time first-Superadmin setup
```

## Regenerating the catalogue seed (optional)

From the `labbok-store/` folder:

```
node scripts/generate-mysql-seed.mjs
```

Reads `../products.js` and rewrites `database/labbok_seed_catalog.sql`.

## Turning on integrations (all optional)

Everything below lives in `config/config.php` and is **off by default** — the
site runs fine without any of it. Add keys to enable a feature.

| Feature | Constant(s) | Where to get it |
|---|---|---|
| Live chat | `TAWK_PROPERTY_ID` (+ `TAWK_WIDGET_ID`) | tawk.to dashboard → Chat Widget embed src |
| Bot protection | `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET` | google.com/recaptcha/admin (v3) |
| AI assistant | `ANTHROPIC_API_KEY` (env var preferred), `ANTHROPIC_MODEL` | console.anthropic.com |

- The **AI assistant** is grounded in your live catalogue and only recommends
  real products. Keep `ANTHROPIC_API_KEY` server-side (use the env var, not the
  file, in production). It's a paid API — a light per-session throttle is built
  in; add your own rate limiting before a high-traffic launch.
- **2FA** needs no keys — any customer or staff member can enable TOTP from
  **My account → Two-factor authentication**.

## Security notes (already in place / planned)

- Passwords hashed with `password_hash()` (bcrypt). CSRF tokens on every form.
  Login attempts (success/fail/logout) recorded in `labbok_login_activity`.
- **Planned next:** 2FA (TOTP — columns already exist), reCAPTCHA v3 on auth
  forms, the admin CRUD screens, the full storefront, tawk.to chat, AI assistant.
