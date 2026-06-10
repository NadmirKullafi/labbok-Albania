# LABBOK — Accounts & Standalone Store Roadmap

Goal: turn the current static site into a real, self-hosted store with customer accounts
(order history & reorder, faster checkout, synced wishlist, marketing list), replacing Shopify.

---

## Honest reality check (read this first)

Accounts themselves are small. What they *require* is a full e-commerce backend:
secure login, a database, payments, order management, inventory, shipping, tax/invoicing,
and EU legal compliance. Today's site is static (HTML/CSS/JS) with no server, so none of
this exists yet.

Your business already runs on **Shopify**, which provides all of the above for roughly
€30–110/month and is already GDPR- and PCI-handled. Replacing it with a custom stack means
**you take on** security, payments compliance, Greek tax e-invoicing, and ongoing maintenance.

Two paths get you the same customer experience with far less risk:
- **Headless Shopify** — keep this exact design, but use Shopify's Storefront + Customer
  Account APIs for cart, login, and checkout. You keep the look; Shopify keeps the burden.
- **Stay on Shopify** for the store; use this build as a marketing/landing site.

If you still want a fully independent store, the plan below is the responsible way to do it.

---

## Recommended stack (fully custom path)

- **Frontend:** the current site (keep the design), hosted on Netlify or Vercel (free tier).
- **Backend / accounts / database:** **Supabase** (managed Postgres + Auth + storage).
  Handles registration, login, password reset, social login, and row-level security.
- **Payments:** **Stripe** (Checkout + Customer Portal). Stripe carries PCI compliance, so
  you never touch card data. Supports cards, Apple/Google Pay, SEPA, and EU VAT via Stripe Tax.
- **Server logic:** serverless functions (Netlify/Vercel) for secure actions — creating
  Stripe sessions, handling payment webhooks, writing orders.
- **Marketing email:** **Brevo** (EU-based) or **Klaviyo** (beauty-DTC standard) for the list
  and automated flows. **Resend** or **Postmark** for order-confirmation emails.

Why Supabase + Stripe: lowest operational burden for a custom build, generous free tiers,
and they offload the two hardest problems (auth security and payment compliance).

---

## Data model (core tables)

- `customers` — id, email, name, created_at (linked to Supabase Auth user)
- `addresses` — customer_id, name, line1, city, postcode, country, phone, is_default
- `products` — synced from products.js (id, name, price, etc.)
- `orders` — id, customer_id, status, totals, shipping, created_at
- `order_items` — order_id, product_id, qty, unit_price
- `wishlists` — customer_id, product_id (this makes the wishlist sync across devices)

---

## Phased roadmap

**Phase 1 — Accounts foundation**
Register / login / logout / password reset (Supabase Auth). A "My account" page.
Move the wishlist from this browser to the customer's account so it syncs.

**Phase 2 — Payments & orders**
Stripe Checkout for real payment. On success, write the order to the database.
Order-confirmation email. "My orders" page with history + one-click reorder.

**Phase 3 — Store operations**
Inventory/stock, shipping rates (GR/EU/INT to match your tiers), discount codes,
the bundle offers and free-gift logic enforced server-side, returns handling.

**Phase 4 — Compliance & launch**
Privacy policy, terms, cookie consent, GDPR data export/delete, Greek **myDATA**
e-invoicing, VAT setup, analytics, and go-live.

**Phase 5 — Marketing**
Newsletter double opt-in into Brevo/Klaviyo, welcome + abandoned-cart flows, the 10% code.

---

## Greece / EU compliance (non-negotiable)

- **GDPR:** privacy policy, lawful consent for marketing, cookie banner, and the ability to
  export and delete a customer's data on request.
- **Greek myDATA:** electronic invoicing/reporting to AADE is mandatory for sales.
  Usually handled via an accounting integration (e.g. an invoicing provider's API).
- **VAT:** correct Greek/EU VAT on prices and invoices (Stripe Tax can automate this).
- **Consumer law:** 14-day EU right of withdrawal, clear returns/refund terms.

A short consultation with an accountant is strongly recommended before taking live payments.

---

## Rough cost (custom path)

- Hosting (Netlify/Vercel): €0 to start
- Supabase: €0 to start, ~€25/mo as you grow
- Stripe: no monthly fee; ~1.5% + €0.25 per EU card transaction
- Email (Brevo/Klaviyo): €0 to start, scales with list size
- Domain: ~€10–15/year
- Plus: your (or a developer's) time to build and maintain, and an accountant for myDATA/VAT.

For comparison, Shopify bundles most of this for a flat monthly fee with no build time.

---

## What I can build for you now (no external accounts needed yet)

- The full **account UI** — register, login, password-reset, and "My account" pages — wired
  to Supabase (you'd paste in your Supabase keys to activate).
- **Wishlist sync** — upgrade the current wishlist to save to the account when logged in.
- **Stripe Checkout** function code + webhook to record orders.
- A **setup guide** with exact steps to create the Supabase project, Stripe account, and deploy.

To actually go live you'll need to create the Supabase and Stripe accounts (free) and provide
their keys — I can't create those for you, but I can do everything around them.

---

## Recommended next step

Start with **Phase 1 (accounts foundation)** so registration, login, and a synced wishlist
work end-to-end. That's the visible win and the base everything else builds on.
