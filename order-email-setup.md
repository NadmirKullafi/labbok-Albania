# LABBOK — Order email alerts

Get an email the moment a customer places an order. It uses a **Supabase Edge Function**
(`supabase/functions/order-email/index.ts`) that sends mail through **Resend**, triggered
by a **Database Webhook** on the `orders` table. No coding needed — just setup clicks.

---

## 1. Create a Resend account (free)

1. Go to **https://resend.com** and sign up.
2. **API Keys → Create API Key** → copy it (starts with `re_...`).
3. For real sending from your own address you'd verify a domain (Domains → Add). For
   **testing**, Resend lets you send from `onboarding@resend.dev` to *your own* email with
   no domain setup — fine to start.

## 2. Add the Edge Function in Supabase

In your Supabase project → **Edge Functions → Create a function**.
- Name it exactly **`order-email`**.
- Paste the contents of `supabase/functions/order-email/index.ts` (in this folder).
- Click **Deploy**.

(If you prefer the CLI: `supabase functions deploy order-email`.)

## 3. Add the secrets

Edge Functions → **Manage secrets** (or "Secrets") → add three:

| Name | Value |
|------|-------|
| `RESEND_API_KEY` | your `re_...` key |
| `ORDER_NOTIFY_EMAIL` | where alerts go — your email (comma-separate for more than one) |
| `ORDER_FROM_EMAIL` | `LABBOK <onboarding@resend.dev>` for testing, or `LABBOK <orders@yourdomain>` once your domain is verified |

## 4. Connect it to new orders (Database Webhook)

**Database → Webhooks → Enable webhooks → Create a new hook**:
- **Table:** `orders`
- **Events:** ✅ Insert
- **Type:** *Supabase Edge Functions*
- **Edge Function:** `order-email`
- Method **POST**, leave the rest default. Save.

Now every new order fires the function, which emails you.

## 5. Test

Place a test order on the site. Within a few seconds you should get an email titled
"New order LB-XXXXXX — … L" with the customer's details and items.

---

## Troubleshooting

- **No email:** open **Edge Functions → order-email → Logs** to see the error.
  - `email failed: ...` → check `RESEND_API_KEY` and that `ORDER_NOTIFY_EMAIL` is set.
  - Resend testing mode only delivers to the email you signed up with until a domain is verified.
- **401 / not authorized:** in the function's settings, turn **"Verify JWT"** off (webhooks
  send a valid service key, but disabling JWT verification avoids edge cases).
- **Customer confirmation email** (sending the buyer a receipt too) is an easy add-on later —
  just say the word.
