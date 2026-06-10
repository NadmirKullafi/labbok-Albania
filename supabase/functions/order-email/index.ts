// Supabase Edge Function: order-email
// Emails the shop whenever a new order is inserted into `orders`.
// Triggered by a Database Webhook (orders → INSERT). Uses Resend to send the email.
//
// Required secrets (Edge Functions → Manage secrets):
//   RESEND_API_KEY      – from resend.com
//   ORDER_NOTIFY_EMAIL  – where alerts go (your email; comma-separate for several)
//   ORDER_FROM_EMAIL    – sender, e.g. "LABBOK <orders@yourdomain>" (or "onboarding@resend.dev" for testing)

import { serve } from "https://deno.land/std@0.224.0/http/server.ts";

const RESEND_API_KEY = Deno.env.get("RESEND_API_KEY") ?? "";
const NOTIFY_TO = Deno.env.get("ORDER_NOTIFY_EMAIL") ?? "";
const FROM = Deno.env.get("ORDER_FROM_EMAIL") ?? "LABBOK <onboarding@resend.dev>";

const lek = (n: unknown) => `${Number(n ?? 0).toLocaleString("de-DE")} L`;

serve(async (req) => {
  try {
    const body = await req.json().catch(() => ({}));
    const o = body.record ?? body; // DB webhook payload puts the new row in `record`
    if (!o || !o.items) return new Response("no order payload", { status: 200 });

    const items = Array.isArray(o.items) ? o.items : [];
    const rows = items
      .map((i: any) => `<tr><td style="padding:4px 8px">${i.name}</td><td align="center" style="padding:4px 8px">${i.qty}</td><td align="right" style="padding:4px 8px">${lek(i.price)}</td></tr>`)
      .join("");
    const pay = o.payment_method === "bank_transfer" ? "Bank transfer" : "Cash on Delivery";

    const html = `
      <div style="font-family:Arial,sans-serif;max-width:560px">
        <h2 style="margin:0 0 6px">New order ${o.ref ?? ""}</h2>
        <p style="margin:0 0 2px"><b>${o.name ?? ""}</b> — ${o.phone ?? ""} ${o.email ? "· " + o.email : ""}</p>
        <p style="margin:0 0 2px;color:#555">${o.address ?? ""}, ${o.city ?? ""} ${o.postcode ?? ""}, ${o.country ?? ""}</p>
        <p style="margin:6px 0">Payment: <b>${pay}</b></p>
        <table cellpadding="0" cellspacing="0" style="border-collapse:collapse;border:1px solid #ddd;width:100%">
          <tr style="background:#f3efe6"><th align="left" style="padding:6px 8px">Product</th><th style="padding:6px 8px">Qty</th><th align="right" style="padding:6px 8px">Price</th></tr>
          ${rows}
        </table>
        <p style="margin:10px 0 0">Subtotal: ${lek(o.subtotal)}<br>Shipping: ${lek(o.shipping)}<br><b>Total: ${lek(o.total)}</b></p>
        ${o.notes ? `<p style="margin:10px 0 0;color:#555">Notes: ${o.notes}</p>` : ""}
      </div>`;

    const res = await fetch("https://api.resend.com/emails", {
      method: "POST",
      headers: { Authorization: `Bearer ${RESEND_API_KEY}`, "Content-Type": "application/json" },
      body: JSON.stringify({
        from: FROM,
        to: NOTIFY_TO.split(",").map((s) => s.trim()).filter(Boolean),
        subject: `New order ${o.ref ?? ""} — ${lek(o.total)}`,
        html,
      }),
    });

    if (!res.ok) return new Response("email failed: " + (await res.text()), { status: 500 });
    return new Response("ok");
  } catch (e) {
    return new Response("error: " + (e as Error).message, { status: 500 });
  }
});
