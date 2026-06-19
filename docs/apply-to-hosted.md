# Applying the foundation to Supabase (staging first, then production)

These migrations create the database backbone: schema, role-based RLS, the
role hierarchy, the audit trigger, and the catalog seed. Apply them to a **free
staging project first**, verify with the pgTAP tests, then repeat on production.

There is no app code in this step — it's all database. You paste SQL into the
Supabase **SQL Editor** and read back the results. Nothing here needs a secret
key or a card.

---

## 0. Create a staging project (once)

1. Go to https://supabase.com → **New project**. Name it e.g. `labbok-staging`,
   pick the Frankfurt region, set a DB password (save it somewhere).
2. Wait ~2 minutes for it to provision.

## 1. Enable pgTAP (for the verification tests)

SQL Editor → New query → run:

```sql
create extension if not exists pgtap;
```

Expected: "Success. No rows returned."

## 2. Apply the migrations, in order

For **each** file below, in this exact order: open it from the repo, copy its
full contents into a new SQL Editor query, and click **Run**. Each should report
success with no error before you move to the next.

1. `supabase/migrations/001_enums_and_profiles.sql`
2. `supabase/migrations/002_catalog_tables.sql`
3. `supabase/migrations/003_order_tables.sql`
4. `supabase/migrations/004_logging_tables.sql`
5. `supabase/migrations/005_rls_helpers_and_enable.sql`
6. `supabase/migrations/006_profiles_rls.sql`
7. `supabase/migrations/007_orders_rls.sql`
8. `supabase/migrations/008_catalog_rls.sql`
9. `supabase/migrations/009_logging_rls.sql`
10. `supabase/migrations/010_audit_trigger.sql`
11. `supabase/migrations/011_login_event_rpc.sql`
12. `supabase/migrations/012_seed_catalog.sql`  ← seeds 96 products / 7 categories

> Order matters: later files reference tables, functions, and policies created
> by earlier ones. If a step errors, stop and fix before continuing.

## 3. Verify with the pgTAP tests

Each test file is self-contained and wrapped in `begin … rollback`, so running
it changes nothing — it just reports pass/fail. Run each in the SQL Editor:

| Test file | What it proves |
|---|---|
| `supabase/tests/001_profiles.sql` | profiles table + auto-profile on signup |
| `supabase/tests/002_catalog.sql` | catalog tables + column types |
| `supabase/tests/003_orders.sql` | order tables + currency default |
| `supabase/tests/004_logging.sql` | audit_log + login_activity exist |
| `supabase/tests/006_profiles_rls.sql` | role hierarchy + last-superadmin guard |
| `supabase/tests/007_orders_rls.sql` | staff access, **superadmin-only delete** |
| `supabase/tests/008_catalog_rls.sql` | admin-only create, **sales column lock** |
| `supabase/tests/009_logging_rls.sql` | **admins can't see superadmin audit rows** |
| `supabase/tests/010_audit_trigger.sql` | field-level before/after audit diff |
| `supabase/tests/011_login_event.sql` | login-activity RPC |

A passing run prints lines like `ok 1 - …`, `ok 2 - …` and ends with no
`not ok`. If any line says `not ok`, copy the whole output back to me.

## 4. Spot-check the seed

```sql
select (select count(*) from products)       as products,   -- expect 96
       (select count(*) from categories)      as categories, -- expect 7
       (select count(*) from product_images)  as images;     -- expect ~96

select name, price, old_price, is_on_offer from products where legacy_id = 1;
-- expect: Calendula Cream | 1820.00 | 2140.00 | true
```

## 5. Promote your first Superadmin

Follow `docs/bootstrap-superadmin.md`.

## 6. Repeat on production

Once staging is green end-to-end, point the SQL Editor at the production project
(`tgufjncuhwncgtvnqfqf`) and repeat **steps 1–5**. The migrations are
idempotent-safe to run once on a fresh DB; do **not** re-run a migration that
already applied (it will error on "already exists"). If you ever need a clean
slate on staging, you can drop and recreate the project.

---

### Notes

- The tests create throwaway `auth.users` rows inside a transaction and roll
  them back, so they leave no data behind.
- `012_seed_catalog.sql` is generated from `products.js` by
  `scripts/generate-product-seed.mjs`. If the catalog changes, regenerate it
  with `node scripts/generate-product-seed.mjs` and re-run only that file on a
  fresh DB.
