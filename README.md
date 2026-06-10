# LABBOK — Lake Aesthetic Clinic

Static storefront for LABBOK organic cosmetics. Plain HTML/CSS/JS, no build step.
Cart, checkout and order history use [Supabase](https://supabase.com) (client-side, publishable key only).
The Instagram feed uses a [Behold](https://behold.so) widget. Bilingual: **Albanian (default)** / English.

## Files
- `index.html` — storefront (catalogue, cart, checkout, pop-ups)
- `admin-orders.html` — order dashboard (Supabase login required)
- `i18n.js` — Albanian/English language layer
- `products.js` — product catalogue (with Albanian fields)
- `supabase-config.js` — Supabase URL + **publishable** key (safe to expose; protected by RLS)
- `privacy.html`, `terms.html`, `shipping.html`, `returns.html`, `distance-sales.html` — legal pages
- `supabase/functions/order-email/` — Supabase Edge Function for order email alerts

## Deploy on GitHub Pages

1. Create a new repository on GitHub (e.g. `labbok-site`). Leave it empty (no README).
2. From this folder, push:

   ```bash
   git remote add origin https://github.com/<your-username>/labbok-site.git
   git branch -M main
   git push -u origin main
   ```

3. On GitHub: **Settings → Pages → Build and deployment → Source: "Deploy from a branch"**, branch **`main`**, folder **`/ (root)`**. Save.
4. After ~1 minute the site is live at `https://<your-username>.github.io/labbok-site/`.

### Custom domain (optional)
In **Settings → Pages → Custom domain**, enter your domain (e.g. `labbok.al`) and add the DNS records GitHub shows. A `CNAME` file will be added to the repo automatically.

## Notes
- All asset paths are relative, so the site works both at the domain root and under a `/repo/` subpath.
- The order-email function is deployed separately on Supabase (see `order-email-setup.md`); its secrets live in Supabase, never in this repo.
