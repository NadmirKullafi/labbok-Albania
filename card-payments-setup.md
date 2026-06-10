# LABBOK — Card payments (BKT — Banka Kombëtare Tregtare)

There's no "paste a key" card setup in Albania — you take cards through a bank's
**e-commerce Virtual POS (VPOS)**. This guide covers applying to **BKT** and turning the
feature on in the site afterwards.

The site is already prepared: a **Card — Visa / Mastercard** option is built into checkout,
hidden behind a flag (`cardEnabled: false` in the `SHOP` block in `index.html`). Flip it to
`true` once you're ready.

---

## 1. Apply to BKT

BKT's **Virtual POS / e-commerce** service lets you accept online ("card-not-present")
payments 24/7, with every merchant enrolled in **Verified by Visa** and **Mastercard
SecureCode** (3-D Secure). BKT is also the bank in Albania that offers **installment sales
in e-commerce**, which can lift conversion on higher-priced sets.

- **Setup fee:** about **€170 one-time** (confirm current pricing with the bank).
- **Apply via:** a BKT branch or your business account manager — ask for **Virtual POS /
  e-commerce**, not just a physical POS terminal.
- **Ask for:** the **integration manual**, your **test (sandbox) credentials**, and whether
  a **pay-by-link** option is available to start before full integration.

Typically required: business registration (NIPT/QKB extract), a **BKT business account**,
owner ID, your **website URL**, and a short description of what you sell. Confirm the exact
list with BKT.

---

## 2. Two ways to run cards

**A) Pay-by-link (start here — zero integration)**
Customer picks "Card" at checkout → the order is saved → you generate a BKT payment link and
send it (email/WhatsApp/SMS) → customer pays → you mark it paid. The site already tells the
customer "we'll send a secure payment link." Just set `cardEnabled: true` once your account
is live and you can use this immediately.

**B) Automatic gateway (full integration — I build this)**
On "Card," the site signs a request and redirects to BKT's secure 3-D Secure page; after
payment the bank redirects back and a small server function verifies the result and marks the
order paid. The card page is the bank's, so **you never handle card data** (PCI stays with
BKT).

To build B, send me from BKT's integration manual:
- The **gateway URLs** (test + live) and the **redirect/callback** flow.
- Your **Merchant ID / Terminal ID**.
- The **signing method** (hash/secret) used to sign requests and verify responses.

Security note: the **store key / secret never goes in the website code** — it lives only in a
Supabase Edge Function (server-side), like the order-email function. I'll wire it there.

---

## 3. Turn it on

- **Pay-by-link:** in `index.html`, set `SHOP.cardEnabled = true`. The Card option appears at
  checkout.
- **Full gateway:** send me the manual + test credentials and I'll add the redirect + a
  `card-pay` Edge Function, test in sandbox, then switch to live.

---

## Quick comparison (if you reconsider)

| Option | Speed to launch | Cards | Notes |
|--------|-----------------|-------|-------|
| BKT pay-by-link | Days (after approval) | Visa/MC | No coding; you send a link per order |
| BKT full gateway | After approval + integration | Visa/MC (+ installments) | Automatic; I build the redirect + verify |
| 2Checkout/Verifone (merchant-of-record) | Fast, no local bank | Global | Higher fees; sells as reseller |

For now we're set up for **Cash on Delivery + bank transfer** (live today), with **card**
ready to switch on the moment BKT approves you.
