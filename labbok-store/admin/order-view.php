<?php
require __DIR__ . '/../app.php';
require_role(['sales', 'admin', 'superadmin']);
require_csrf();

$id = $_GET['id'] ?? ($_POST['id'] ?? '');

// Delete (superadmin only)
if (($_POST['action'] ?? '') === 'delete') {
    if (!can_delete_order()) { http_response_code(403); die('Only a superadmin can delete orders.'); }
    $num = db()->prepare('SELECT order_number FROM ' . tbl('orders') . ' WHERE id = ?');
    $num->execute([$id]);
    if ($n = $num->fetchColumn()) {
        db()->prepare('DELETE FROM ' . tbl('orders') . ' WHERE id = ?')->execute([$id]);
        audit_log('delete', 'order', $id, ['order_number' => ['old' => $n, 'new' => null]]);
        flash('Order deleted.');
    }
    redirect('/admin/orders.php');
}

// Add a tracking update (any staff)
if (($_POST['action'] ?? '') === 'track') {
    $status = $_POST['status'] ?? 'pending';
    $allowed = ['pending','paid','processing','shipped','delivered','cancelled'];
    if (in_array($status, $allowed, true)) {
        db()->prepare('INSERT INTO ' . tbl('order_tracking') . ' (id,order_id,status,carrier,tracking_number,note,updated_by) VALUES (?,?,?,?,?,?,?)')
            ->execute([uuid(), $id, $status, trim($_POST['carrier'] ?? '') ?: null,
                       trim($_POST['tracking_number'] ?? '') ?: null, trim($_POST['note'] ?? '') ?: null, current_user()['id']]);
        db()->prepare('UPDATE ' . tbl('orders') . ' SET status = ? WHERE id = ?')->execute([$status, $id]);
        audit_log('update', 'order', $id, ['status' => ['new' => $status]]);
        flash('Tracking updated.');
    }
    redirect('/admin/order-view.php?id=' . urlencode($id));
}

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

$timeline = db()->prepare('SELECT t.*, u.email AS by_email FROM ' . tbl('order_tracking') . ' t LEFT JOIN ' . tbl('users') . ' u ON u.id = t.updated_by WHERE t.order_id = ? ORDER BY t.created_at DESC');
$timeline->execute([$id]);
$timeline = $timeline->fetchAll();

$pageTitle = 'Order ' . $order['order_number'];
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="max-w-4xl mx-auto px-5 py-8">
  <a href="<?= url('/admin/orders.php') ?>" class="text-sm text-goldink underline">← All orders</a>
  <div class="flex items-center justify-between mt-2 mb-6">
    <h1 class="font-serif text-3xl"><?= h($order['order_number']) ?></h1>
    <div class="flex items-center gap-3">
      <a href="<?= url('/admin/receipt.php?id=' . urlencode($id)) ?>" target="_blank" class="px-3 py-1.5 rounded-full border border-line text-sm hover:border-gold">Print receipt</a>
      <span class="px-3 py-1 rounded-full bg-paper border border-line text-sm"><?= h($order['status']) ?></span>
    </div>
  </div>

  <div class="grid md:grid-cols-2 gap-6">
    <section class="bg-white border border-line rounded-2xl p-6">
      <h2 class="font-serif text-xl mb-3">Items</h2>
      <table class="w-full text-sm">
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr class="border-b border-line/60">
            <td class="py-2"><?= h($it['name_snapshot']) ?> <span class="text-ink/40">× <?= (int) $it['qty'] ?></span></td>
            <td class="py-2 text-right"><?= money($it['unit_price_snapshot'] * $it['qty'], $order['currency']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td class="pt-3 text-ink/50">Subtotal</td><td class="pt-3 text-right"><?= money($order['subtotal'], $order['currency']) ?></td></tr>
          <tr><td class="text-ink/50">Shipping</td><td class="text-right"><?= money($order['shipping'], $order['currency']) ?></td></tr>
          <tr><td class="font-medium pt-1">Total</td><td class="font-medium text-right pt-1"><?= money($order['total'], $order['currency']) ?></td></tr>
        </tfoot>
      </table>
      <?php
        $methodLabels = ['online' => 'Online store', 'walk_in' => 'Walk-in', 'instagram' => 'Instagram', 'contact' => 'Contact / DM', 'phone' => 'Phone'];
        $displayName = $order['customer_name'] ?: ($order['account_name'] ?: ($order['customer_email'] ?: 'Guest'));
      ?>
      <dl class="text-sm text-ink/60 mt-4 space-y-1">
        <div class="flex gap-2"><dt class="w-24 text-ink/40">Client</dt><dd><?= h($displayName) ?></dd></div>
        <?php if ($order['customer_phone'] || $order['account_phone']): ?>
          <div class="flex gap-2"><dt class="w-24 text-ink/40">Phone</dt><dd><?= h($order['customer_phone'] ?: $order['account_phone']) ?></dd></div>
        <?php endif; ?>
        <?php if ($order['customer_email']): ?>
          <div class="flex gap-2"><dt class="w-24 text-ink/40">Email</dt><dd><?= h($order['customer_email']) ?></dd></div>
        <?php endif; ?>
        <div class="flex gap-2"><dt class="w-24 text-ink/40">Purchased via</dt><dd><?= h($methodLabels[$order['purchase_method']] ?? $order['purchase_method']) ?></dd></div>
      </dl>
    </section>

    <section class="bg-white border border-line rounded-2xl p-6">
      <h2 class="font-serif text-xl mb-3">Update tracking</h2>
      <form method="post" class="space-y-3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="track">
        <input type="hidden" name="id" value="<?= h($id) ?>">
        <select name="status" class="w-full px-3 py-2 rounded-lg border border-line">
          <?php foreach (['pending','paid','processing','shipped','delivered','cancelled'] as $s): ?>
            <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="grid grid-cols-2 gap-2">
          <input name="carrier" placeholder="Carrier" class="px-3 py-2 rounded-lg border border-line">
          <input name="tracking_number" placeholder="Tracking #" class="px-3 py-2 rounded-lg border border-line">
        </div>
        <input name="note" placeholder="Note (optional)" class="w-full px-3 py-2 rounded-lg border border-line">
        <button class="px-4 py-2 rounded-full bg-ink text-paper text-sm hover:bg-goldink">Add update</button>
      </form>

      <h3 class="font-serif text-lg mt-6 mb-2">History</h3>
      <ul class="space-y-2 text-sm">
        <?php foreach ($timeline as $t): ?>
          <li class="border-l-2 border-gold pl-3">
            <span class="font-medium"><?= h(ucfirst($t['status'])) ?></span>
            <?php if ($t['carrier'] || $t['tracking_number']): ?>
              <span class="text-ink/50">· <?= h(trim($t['carrier'] . ' ' . $t['tracking_number'])) ?></span>
            <?php endif; ?>
            <div class="text-xs text-ink/40"><?= h(date('d M Y H:i', strtotime($t['created_at']))) ?> · <?= h($t['by_email'] ?: 'system') ?><?= $t['note'] ? ' · ' . h($t['note']) : '' ?></div>
          </li>
        <?php endforeach; ?>
        <?php if (!$timeline): ?><li class="text-ink/50">No tracking updates yet.</li><?php endif; ?>
      </ul>
    </section>
  </div>

  <?php if (can_delete_order()): ?>
    <form method="post" class="mt-6" onsubmit="return confirm('Permanently delete this order?')">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" value="<?= h($id) ?>">
      <button class="text-red-600 underline text-sm">Delete this order (superadmin)</button>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../partials/footer.php';
