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
  `labbok_gr_seed.sql`, `labbok_concerns_seed.sql`, then **`labbok_migration_2026_07.sql`**
  (adds the settings table + order/product columns and converts seeded EUR prices to
  Albanian Lek — the seeds themselves are still in EUR, so this migration is required).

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
