<?php
require __DIR__ . '/../app.php';
require_login();
$u = current_user();

// the customer's own orders (+ latest tracking status)
$orders = db()->prepare(
    'SELECT o.order_number, o.status, o.total, o.currency, o.created_at,
            (SELECT t.status FROM ' . tbl('order_tracking') . ' t
               WHERE t.order_id = o.id ORDER BY t.created_at DESC LIMIT 1) AS tracked_status
     FROM ' . tbl('orders') . ' o
     WHERE o.customer_id = ?
     ORDER BY o.created_at DESC'
);
$orders->execute([$u['id']]);
$orders = $orders->fetchAll();

$pageTitle = 'My account';
require __DIR__ . '/../partials/header.php';
?>
<div class="max-w-3xl mx-auto px-5 py-12">
  <h1 class="font-serif text-3xl mb-1">My account</h1>
  <p class="text-sm text-ink/60 mb-8">
    <?= h($u['email']) ?> · role: <span class="font-medium"><?= h($u['role']) ?></span>
  </p>

  <section class="bg-white rounded-2xl border border-line p-6 mb-6">
    <h2 class="font-serif text-xl mb-4">Profile</h2>
    <dl class="grid grid-cols-3 gap-2 text-sm">
      <dt class="text-ink/50">Name</dt><dd class="col-span-2"><?= h($u['full_name'] ?: '—') ?></dd>
      <dt class="text-ink/50">Phone</dt><dd class="col-span-2"><?= h($u['phone'] ?: '—') ?></dd>
      <dt class="text-ink/50">2FA</dt><dd class="col-span-2"><?= $u['two_factor_enabled'] ? '<span class="text-green-700">Enabled</span>' : 'Not set up' ?> · <a href="<?= url('/account/2fa.php') ?>" class="text-goldink underline"><?= $u['two_factor_enabled'] ? 'manage' : 'set up' ?></a></dd>
    </dl>
  </section>

  <section class="bg-white rounded-2xl border border-line p-6">
    <h2 class="font-serif text-xl mb-4">My orders</h2>
    <?php if (!$orders): ?>
      <p class="text-sm text-ink/60">You have no orders yet.</p>
    <?php else: ?>
      <table class="w-full text-sm">
        <thead class="text-left text-ink/50 border-b border-line">
          <tr><th class="py-2">Order</th><th>Status</th><th>Total</th><th>Date</th></tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr class="border-b border-line/60">
            <td class="py-2 font-mono"><?= h($o['order_number']) ?></td>
            <td><span class="px-2 py-0.5 rounded-full bg-paper border border-line text-xs"><?= h($o['tracked_status'] ?: $o['status']) ?></span></td>
            <td><?= money($o['total'], $o['currency']) ?></td>
            <td class="text-ink/50"><?= h(date('d M Y', strtotime($o['created_at']))) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../partials/footer.php';
