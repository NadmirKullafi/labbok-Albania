<?php
require __DIR__ . '/../app.php';
require_role(['sales', 'admin', 'superadmin']);

$rows = db()->query(
    'SELECT o.id, o.order_number, o.status, o.total, o.currency, o.created_at,
            u.email AS customer_email
     FROM ' . tbl('orders') . ' o
     LEFT JOIN ' . tbl('users') . ' u ON u.id = o.customer_id
     ORDER BY o.created_at DESC'
)->fetchAll();

$pageTitle = 'Orders';
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="max-w-6xl mx-auto px-5 py-8">
  <div class="flex items-center justify-between mb-6">
    <h1 class="font-serif text-3xl">Orders <span class="text-ink/40 text-xl">(<?= count($rows) ?>)</span></h1>
    <?php if (can_create_order()): ?>
      <a href="<?= url('/admin/order-create.php') ?>" class="px-4 py-2 rounded-full bg-ink text-paper text-sm hover:bg-goldink">+ New order</a>
    <?php endif; ?>
  </div>

  <div class="bg-white rounded-2xl border border-line overflow-hidden">
    <table class="w-full text-sm">
      <thead class="text-left text-ink/50 border-b border-line bg-paper/50">
        <tr><th class="px-4 py-3">Order</th><th>Customer</th><th>Status</th><th>Total</th><th>Date</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $o): ?>
        <tr class="border-b border-line/60">
          <td class="px-4 py-3 font-mono"><?= h($o['order_number']) ?></td>
          <td class="text-ink/60"><?= h($o['customer_email'] ?: 'guest') ?></td>
          <td><span class="px-2 py-0.5 rounded-full bg-paper border border-line text-xs"><?= h($o['status']) ?></span></td>
          <td><?= money($o['total'], $o['currency']) ?></td>
          <td class="text-ink/50"><?= h(date('d M Y', strtotime($o['created_at']))) ?></td>
          <td class="px-4 text-right"><a href="<?= url('/admin/order-view.php?id=' . urlencode($o['id'])) ?>" class="text-goldink underline">Open</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="6" class="px-4 py-6 text-ink/50">No orders yet.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../partials/footer.php';
