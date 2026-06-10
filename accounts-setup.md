# LABBOK — Accounts setup (Phase 1)

This turns on customer accounts: **register, login, logout, password reset**, a
**My Account** panel, and a **wishlist that syncs to the account** (so it follows the
customer across devices). Everything is already wired in the site — you just need to
create a free Supabase project and paste two keys.

The site works fine with this left blank; the wishlist simply stays on the one device.

---

## 1. Create a Supabase project (free)

1. Go to **https://supabase.com** and sign up.
2. Click **New project**. Pick a name and a strong database password, choose a region
   close to your customers (e.g. Frankfurt for Europe), and create it.
3. Wait ~2 minutes for it to provision.

## 2. Get your keys

In the project: **Project Settings → API**. Copy:
- **Project URL** (looks like `https://abcdxyz.supabase.co`)
- **anon / public** key (a long token — this one is safe to put in front-end code)

Open **`supabase-config.js`** in this folder and paste them in:

```js
window.SUPABASE_URL = "https://abcdxyz.supabase.co";
window.SUPABASE_ANON_KEY = "eyJhbGciOiJI...";
```

## 3. Create the wishlist table

In the project: **SQL Editor → New query**, paste the following, and click **Run**:

```sql
create table public.wishlists (
  id uuid primary key default gen_random_uuid(),
  user_id uuid not null references auth.users(id) on delete cascade,
  product_id integer not null,
  created_at timestamptz default now(),
  unique (user_id, product_id)
);

alter table public.wishlists enable row level security;

create policy "Users read own wishlist"
  on public.wishlists for select using (auth.uid() = user_id);

create policy "Users add to own wishlist"
  on public.wishlists for insert with check (auth.uid() = user_id);

create policy "Users remove from own wishlist"
  on public.wishlists for delete using (auth.uid() = user_id);
```

Row-Level Security means each customer can only ever see and change **their own**
wishlist — important for privacy.

## 4. Configure auth

In **Authentication → Providers**, make sure **Email** is enabled (it is by default).

**Email confirmation:** by default Supabase emails a confirmation link on sign-up.
- Leave it **on** for real launch (more secure).
- Turn it **off** (Authentication → Providers → Email → "Confirm email") if you want
  instant sign-in while testing.

**Redirect URLs (needed for password reset):** in **Authentication → URL Configuration**,
set **Site URL** to where the site is hosted (e.g. `https://labbok.gr` or your Netlify
URL). For local testing you can add `http://localhost:3000` etc. The reset email links
back here, and the site automatically shows a "set a new password" box.

## 5. Test it

Open the site, click the **person icon** in the header:
- Create an account → sign in.
- Tap the ♡ on a few products, then open **My Account** — they're saved to your account.
- Sign in from another browser/device → the same wishlist appears.
- Use **Forgot password** to confirm the reset email arrives.

---

## 6. Orders table (checkout — Cash on Delivery / bank transfer)

Run this in **SQL Editor** to enable checkout + order history:

```sql
create table public.orders (
  id uuid primary key default gen_random_uuid(),
  ref text,
  user_id uuid references auth.users(id) on delete set null,
  name text, email text, phone text,
  address text, city text, postcode text,
  country text default 'Albania',
  items jsonb not null,
  subtotal numeric, shipping numeric, total numeric,
  payment_method text,            -- 'cod' or 'bank_transfer'
  notes text,
  status text default 'new',
  created_at timestamptz default now()
);

alter table public.orders enable row level security;

-- Anyone (incl. guests checking out) can place an order:
create policy "Anyone can create an order"
  on public.orders for insert with check (true);

-- Logged-in customers can read their own orders:
create policy "Users read own orders"
  on public.orders for select using (auth.uid() = user_id);
```

Then open **`index.html`** and edit the `SHOP` block near the top of the script with your
real **bank name, account holder, and IBAN** (used on the bank-transfer confirmation), and
the currency symbol if you switch to Lek.

**Seeing new orders:** they land in **Table Editor → orders** in Supabase. For email
alerts on each order, add a Database Webhook or an Edge Function later (Phase 2.5).

---

## Notes & what's next

- The anon key is meant to be public; security comes from the Row-Level Security policies
  above, not from hiding the key.
- **Payments:** Stripe isn't available to Albanian businesses. We launch with Cash on
  Delivery + bank transfer; card payments later need a bank Virtual POS (BKT/Raiffeisen)
  or a Greek entity — see chat for details.
- **Currency:** prices are shown in € right now. For an Albanian store you may want Lek
  (ALL) — tell me and I'll convert the catalogue and currency formatting.
- For a real launch you'll also want the GDPR items (privacy policy, data export/delete)
  noted in the roadmap.
