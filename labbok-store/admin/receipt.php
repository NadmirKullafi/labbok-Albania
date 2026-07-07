<?php
require __DIR__ . '/../app.php';
require_role(['sales', 'admin', 'superadmin']);

$id = $_GET['id'] ?? '';
$o = db()->prepare(
    'SELECT o.*, u.email AS customer_email, u.full_name AS account_name, u.phone AS account_phone
     FROM ' . tbl('orders') . ' o LEFT JOIN ' . tbl('users') . ' u ON u.id = o.customer_id
     WHERE o.id = ? LIMIT 1'
);
$o->execute([$id]);
$order = $o->fetch();
if (!$order) { http_response_code(404); die('Order not found.'); }

$items = db()->prepare('SELECT * FROM ' . tbl('order_items') . ' WHERE order_id = ?');
$items->execute([$id]);
$items = $items->fetchAll();

$addr = $order['shipping_address'] ? json_decode($order['shipping_address'], true) : null;
$cur  = $order['currency'] ?: store_currency();

$methodLabels = ['online' => 'Online store', 'walk_in' => 'Walk-in', 'instagram' => 'Instagram', 'contact' => 'Contact / DM', 'phone' => 'Phone'];
$clientName = $order['customer_name'] ?: ($order['account_name'] ?: (($addr['name'] ?? '') ?: 'Guest'));
$clientPhone = $order['customer_phone'] ?: ($order['account_phone'] ?: ($addr['phone'] ?? ''));
$clientEmail = $order['customer_email'] ?: ($addr['email'] ?? '');
$logo = BASE_URL . '/assets/logo.webp';
?>
<!doctype html>
<html lang="sq">
<head>
<meta charset="utf-8">
<title>Faturë <?= h($order['order_number']) ?></title>
<style>
  :root { --ink:#2a2118; --muted:#8a8172; --line:#e3ddd2; --gold:#6f5a3a; }
  * { box-sizing: border-box; }
  html,body { margin:0; padding:0; }
  body { font-family: Georgia, 'Times New Roman', serif; color: var(--ink); background:#f3efe8; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .sheet { max-width: 720px; margin: 24px auto; background:#fff; padding: 48px 52px; box-shadow: 0 2px 24px rgba(0,0,0,.08); }
  .toolbar { max-width:720px; margin: 16px auto 0; text-align:right; }
  .btn { font-family: Arial, sans-serif; font-size:12px; letter-spacing:.08em; text-transform:uppercase; padding:10px 18px; border:1px solid var(--ink); background:var(--ink); color:#fff; cursor:pointer; text-decoration:none; }
  .btn.ghost { background:#fff; color:var(--ink); margin-right:8px; }
  .head { display:flex; justify-content:space-between; align-items:flex-start; border-bottom:2px solid var(--ink); padding-bottom:20px; }
  .brand img { height:34px; }
  .brand .tag { font-family: Arial, sans-serif; font-size:10px; letter-spacing:.28em; text-transform:uppercase; color:var(--muted); margin-top:8px; }
  .doc { text-align:right; }
  .doc h1 { font-size:22px; letter-spacing:.12em; text-transform:uppercase; margin:0 0 6px; font-weight:400; }
  .doc .num { font-family: 'Courier New', monospace; font-size:13px; }
  .doc .date { font-family: Arial, sans-serif; font-size:12px; color:var(--muted); margin-top:4px; }
  .parties { display:flex; justify-content:space-between; gap:32px; margin:28px 0; }
  .parties h2 { font-family: Arial, sans-serif; font-size:10px; letter-spacing:.14em; text-transform:uppercase; color:var(--muted); margin:0 0 8px; }
  .parties p { margin:2px 0; font-size:14px; }
  table { width:100%; border-collapse:collapse; margin-top:8px; }
  thead th { font-family: Arial, sans-serif; font-size:10px; letter-spacing:.1em; text-transform:uppercase; color:var(--muted); text-align:left; padding:8px 0; border-bottom:1px solid var(--line); }
  thead th.r, tbody td.r, tfoot td.r { text-align:right; }
  tbody td { padding:12px 0; border-bottom:1px solid var(--line); font-size:14px; }
  tbody td .q { color:var(--muted); font-size:12px; }
  tfoot td { padding:6px 0; font-size:14px; }
  tfoot tr.total td { font-size:16px; font-weight:bold; border-top:2px solid var(--ink); padding-top:12px; }
  .foot { margin-top:36px; border-top:1px solid var(--line); padding-top:18px; font-family: Arial, sans-serif; font-size:11px; color:var(--muted); line-height:1.7; }
  .foot .thanks { font-family: Georgia, serif; font-size:15px; color:var(--ink); margin-bottom:10px; }
  @media print {
    body { background:#fff; }
    .toolbar { display:none; }
    .sheet { box-shadow:none; margin:0; max-width:none; padding:0 8mm; }
    @page { margin: 14mm; }
  }
</style>
</head>
<body>
<div class="toolbar">
  <a href="<?= url('/admin/order-view.php?id=' . urlencode($id)) ?>" class="btn ghost">← Back</a>
  <button class="btn" onclick="window.print()">Print / Save PDF</button>
</div>

<div class="sheet">
  <div class="head">
    <div class="brand">
      <img src="<?= h($logo) ?>" alt="<?= h(SITE_NAME) ?>">
      <div class="tag">Pure organic formulas</div>
    </div>
    <div class="doc">
      <h1>Faturë</h1>
      <div class="num"><?= h($order['order_number']) ?></div>
      <div class="date"><?= h(date('d M Y H:i', strtotime($order['created_at']))) ?> · <?= h(ucfirst($order['status'])) ?></div>
    </div>
  </div>

  <div class="parties">
    <div>
      <h2>Klienti</h2>
      <p><strong><?= h($clientName) ?></strong></p>
      <?php if ($clientPhone): ?><p><?= h($clientPhone) ?></p><?php endif; ?>
      <?php if ($clientEmail): ?><p><?= h($clientEmail) ?></p><?php endif; ?>
      <?php if ($addr && ($addr['address'] ?? '')): ?>
        <p><?= h($addr['address']) ?></p>
        <p><?= h(trim(($addr['city'] ?? '') . ' ' . ($addr['postcode'] ?? ''))) ?><?= ($addr['country'] ?? '') ? ', ' . h($addr['country']) : '' ?></p>
      <?php endif; ?>
      <p style="color:var(--muted);font-family:Arial,sans-serif;font-size:12px;margin-top:8px;">
        Mënyra: <?= h($methodLabels[$order['purchase_method']] ?? $order['purchase_method']) ?>
      </p>
    </div>
    <div style="text-align:right;">
      <h2>Shitësi</h2>
      <p><strong><?= h(SITE_NAME) ?></strong></p>
      <p><?= h(CONTACT_ADDRESS) ?></p>
      <p><?= h(CONTACT_PHONE) ?></p>
      <p><?= h(CONTACT_EMAIL) ?></p>
    </div>
  </div>

  <table>
    <thead>
      <tr><th>Produkti</th><th class="r">Njësi</th><th class="r">Sasia</th><th class="r">Vlera</th></tr>
    </thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= h($it['name_snapshot']) ?></td>
          <td class="r"><?= money($it['unit_price_snapshot'], $cur) ?></td>
          <td class="r"><?= (int) $it['qty'] ?></td>
          <td class="r"><?= money($it['unit_price_snapshot'] * $it['qty'], $cur) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><td colspan="2"></td><td class="r" style="color:var(--muted);">Nëntotali</td><td class="r"><?= money($order['subtotal'], $cur) ?></td></tr>
      <tr><td colspan="2"></td><td class="r" style="color:var(--muted);">Transporti</td><td class="r"><?= $order['shipping'] > 0 ? money($order['shipping'], $cur) : 'Falas' ?></td></tr>
      <tr class="total"><td colspan="2"></td><td class="r">Totali</td><td class="r"><?= money($order['total'], $cur) ?></td></tr>
    </tfoot>
  </table>

  <div class="foot">
    <div class="thanks">Faleminderit për porosinë tuaj.</div>
    Pagesa në dorëzim (COD), përveçse kur është rënë dakord ndryshe.
    Për pyetje rreth porosisë, na kontaktoni në <?= h(CONTACT_EMAIL) ?> ose <?= h(CONTACT_PHONE) ?>.<br>
    <?= h(SITE_NAME) ?> · <?= h(INSTAGRAM_HANDLE) ?>
  </div>
</div>
</body>
</html>
