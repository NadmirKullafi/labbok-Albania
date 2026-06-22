<?php
require __DIR__ . '/app.php';

$orderNo = trim($_GET['order'] ?? '');
$order = null; $timeline = [];
if ($orderNo !== '') {
    $s = db()->prepare('SELECT id, order_number, status, total, currency, created_at FROM ' . tbl('orders') . ' WHERE order_number = ? LIMIT 1');
    $s->execute([$orderNo]);
    $order = $s->fetch();
    if ($order) {
        $t = db()->prepare('SELECT status, carrier, tracking_number, note, created_at FROM ' . tbl('order_tracking') . ' WHERE order_id = ? ORDER BY created_at ASC');
        $t->execute([$order['id']]);
        $timeline = $t->fetchAll();
    }
}

$pageTitle = 'Track order';
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-xl mx-auto px-5 py-12">
  <h1 class="font-serif text-4xl mb-6">Track your order</h1>

  <form method="get" class="flex gap-2 mb-8">
    <input name="order" value="<?= h($orderNo) ?>" placeholder="Order number, e.g. LB-20260619-AB12CD"
           class="flex-1 px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
    <button class="px-5 py-2.5 rounded-full bg-ink text-paper">Track</button>
  </form>

  <?php if ($orderNo !== '' && !$order): ?>
    <p class="text-ink/60">No order found with that number.</p>
  <?php elseif ($order): ?>
    <div class="bg-white border border-line rounded-2xl p-6">
      <div class="flex justify-between mb-1">
        <span class="font-mono"><?= h($order['order_number']) ?></span>
        <span class="px-2 py-0.5 rounded-full bg-paper border border-line text-xs"><?= h($order['status']) ?></span>
      </div>
      <p class="text-sm text-ink/50 mb-5">Placed <?= h(date('d M Y', strtotime($order['created_at']))) ?> · <?= money($order['total'], $order['currency']) ?></p>
      <ol class="space-y-3">
        <?php foreach ($timeline as $t): ?>
          <li class="border-l-2 border-gold pl-3">
            <div class="font-medium"><?= h(ucfirst($t['status'])) ?></div>
            <?php if ($t['carrier'] || $t['tracking_number']): ?><div class="text-sm text-ink/60"><?= h(trim($t['carrier'] . ' ' . $t['tracking_number'])) ?></div><?php endif; ?>
            <div class="text-xs text-ink/40"><?= h(date('d M Y H:i', strtotime($t['created_at']))) ?><?= $t['note'] ? ' · ' . h($t['note']) : '' ?></div>
          </li>
        <?php endforeach; ?>
        <?php if (!$timeline): ?><li class="text-ink/50 text-sm">No updates yet.</li><?php endif; ?>
      </ol>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php';
