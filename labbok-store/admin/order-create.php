<?php
require __DIR__ . '/../app.php';
require_role(['sales', 'admin', 'superadmin']);
require_csrf();

$products = db()->query('SELECT id, name, price FROM ' . tbl('products') . ' WHERE is_published = 1 ORDER BY name')->fetchAll();
$customers = db()->query('SELECT id, email FROM ' . tbl('users') . " WHERE role='customer' ORDER BY email")->fetchAll();
$priceById = [];
foreach ($products as $p) $priceById[$p['id']] = $p;

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ids = $_POST['product_id'] ?? [];
    $qtys = $_POST['qty'] ?? [];
    $lines = [];
    $subtotal = 0.0;
    foreach ($ids as $i => $pid) {
        $qty = (int) ($qtys[$i] ?? 0);
        if ($pid && $qty > 0 && isset($priceById[$pid])) {
            $pr = $priceById[$pid];
            $lines[] = ['product_id' => $pid, 'name' => $pr['name'], 'price' => (float) $pr['price'], 'qty' => $qty];
            $subtotal += (float) $pr['price'] * $qty;
        }
    }
    $shipping = max(0, (float) ($_POST['shipping'] ?? 0));
    $customerName  = trim($_POST['customer_name'] ?? '') ?: null;
    $customerPhone = trim($_POST['customer_phone'] ?? '') ?: null;
    $methods = ['online', 'walk_in', 'instagram', 'contact', 'phone'];
    $method  = in_array($_POST['purchase_method'] ?? '', $methods, true) ? $_POST['purchase_method'] : 'walk_in';

    if (!$lines) {
        $error = 'Add at least one product line.';
    } else {
        $orderId = uuid();
        $total = $subtotal + $shipping;
        db()->prepare(
            'INSERT INTO ' . tbl('orders') .
            ' (id,order_number,customer_id,customer_name,customer_phone,created_by,purchase_method,status,subtotal,shipping,total,currency)' .
            ' VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $orderId, order_number(), $_POST['customer_id'] ?: null, $customerName, $customerPhone,
            current_user()['id'], $method, 'pending', $subtotal, $shipping, $total, store_currency(),
        ]);
        $insItem = db()->prepare('INSERT INTO ' . tbl('order_items') . ' (id,order_id,product_id,name_snapshot,unit_price_snapshot,qty) VALUES (?,?,?,?,?,?)');
        foreach ($lines as $ln) {
            $insItem->execute([uuid(), $orderId, $ln['product_id'], $ln['name'], $ln['price'], $ln['qty']]);
        }
        db()->prepare('INSERT INTO ' . tbl('order_tracking') . ' (id,order_id,status,note,updated_by) VALUES (?,?,?,?,?)')
            ->execute([uuid(), $orderId, 'pending', 'Order created', current_user()['id']]);
        audit_log('insert', 'order', $orderId, ['total' => ['old' => null, 'new' => $total]]);
        flash('Order created.');
        redirect('/admin/order-view.php?id=' . urlencode($orderId));
    }
}

$pageTitle = 'New order';
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="max-w-2xl mx-auto px-5 py-8">
  <h1 class="font-serif text-3xl mb-6">Record an order</h1>
  <?php if ($error): ?>
    <div class="rounded-lg px-4 py-3 text-sm bg-red-50 text-red-800 border border-red-200 mb-4"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="post" class="bg-white border border-line rounded-2xl p-6 space-y-4">
    <?= csrf_field() ?>
    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block text-sm mb-1">Linked account <span class="text-ink/40">(optional)</span></label>
        <select name="customer_id" class="w-full px-3 py-2.5 rounded-lg border border-line">
          <option value="">— none / walk-in —</option>
          <?php foreach ($customers as $c): ?>
            <option value="<?= h($c['id']) ?>"><?= h($c['email']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-sm mb-1">Method of purchase</label>
        <select name="purchase_method" class="w-full px-3 py-2.5 rounded-lg border border-line">
          <?php foreach (['walk_in' => 'Walk-in', 'instagram' => 'Instagram', 'contact' => 'Contact / DM', 'phone' => 'Phone', 'online' => 'Online store'] as $mv => $ml): ?>
            <option value="<?= $mv ?>"><?= $ml ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block text-sm mb-1">Client name</label>
        <input name="customer_name" placeholder="e.g. Elira K." class="w-full px-3 py-2.5 rounded-lg border border-line">
      </div>
      <div>
        <label class="block text-sm mb-1">Client phone</label>
        <input name="customer_phone" placeholder="+355 …" class="w-full px-3 py-2.5 rounded-lg border border-line">
      </div>
    </div>

    <div>
      <label class="block text-sm mb-1">Items</label>
      <div id="lines" class="space-y-2">
        <div class="flex gap-2 line">
          <select name="product_id[]" class="flex-1 px-3 py-2 rounded-lg border border-line">
            <option value="">— choose product —</option>
            <?php foreach ($products as $p): ?>
              <option value="<?= h($p['id']) ?>"><?= h($p['name']) ?> — <?= money($p['price']) ?></option>
            <?php endforeach; ?>
          </select>
          <input name="qty[]" type="number" min="1" value="1" class="w-20 px-3 py-2 rounded-lg border border-line">
        </div>
      </div>
      <button type="button" id="addLine" class="text-goldink underline text-sm mt-2">+ add another item</button>
    </div>

    <div>
      <label class="block text-sm mb-1">Shipping (<?= h(store_currency()) ?>)</label>
      <input name="shipping" type="number" step="1" min="0" value="<?= h((string) (float) setting('shipping_flat', 0)) ?>" class="w-40 px-3 py-2.5 rounded-lg border border-line">
      <p class="text-xs text-ink/40 mt-1">Default flat rate; set 0 for free / in-store pickup.</p>
    </div>

    <button class="px-5 py-2.5 rounded-full bg-ink text-paper hover:bg-goldink transition">Create order</button>
  </form>
</div>

<script>
  document.getElementById('addLine').addEventListener('click', function () {
    var first = document.querySelector('#lines .line');
    var clone = first.cloneNode(true);
    clone.querySelectorAll('select,input').forEach(function (el) {
      if (el.tagName === 'SELECT') el.selectedIndex = 0; else el.value = '1';
    });
    document.getElementById('lines').appendChild(clone);
  });
</script>
<?php require __DIR__ . '/../partials/footer.php';
