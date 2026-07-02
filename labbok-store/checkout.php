<?php
require __DIR__ . '/app.php';
require_csrf();

$items = cart_items();
if (!$items) { redirect('/cart.php'); }

// Re-price AND re-check stock from the DB (never trust client prices or cart state).
// $notices lists anything that changed since the item was added to the cart — a missing
// item is silently dropping money off the total unless we tell the customer why.
$ids = array_keys($items);
$in = implode(',', array_fill(0, count($ids), '?'));
$stmt = db()->prepare('SELECT id, name, price, stock_qty FROM ' . tbl('products') . " WHERE id IN ($in) AND is_published = 1");
$stmt->execute($ids);
$found = $stmt->fetchAll();
$foundIds = array_column($found, 'id');

$lines = [];
$subtotal = 0.0;
$notices = [];

foreach ($found as $p) {
    $requestedQty = (int) $items[$p['id']];
    $availableQty = (int) $p['stock_qty'];
    $qty = min($requestedQty, $availableQty);
    if ($qty < $requestedQty) {
        $notices[] = $availableQty > 0
            ? $p['name'] . ' — only ' . $availableQty . ' left in stock, quantity was reduced.'
            : $p['name'] . ' is no longer in stock and was removed from your order.';
    }
    if ($qty <= 0) { continue; }
    $lines[] = ['product_id' => $p['id'], 'name' => $p['name'], 'price' => (float) $p['price'], 'qty' => $qty];
    $subtotal += (float) $p['price'] * $qty;
}
foreach (array_diff($ids, $foundIds) as $missingId) {
    $notices[] = 'An item in your cart is no longer available and was removed.';
}

$shipping = 0.0; // flat — adjust to your rates later
$total = $subtotal + $shipping;

$u = current_user();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'place') {
    if ($notices) {
        $error = 'Your cart changed since you loaded this page — please review the updated order below and try again.';
    } elseif (!$lines) {
        $error = 'Your cart is empty.';
    } elseif (!recaptcha_verify($_POST['recaptcha_token'] ?? null, 'checkout')) {
        $error = 'Verification failed. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter your name and a valid email.';
        } else {
            $orderId = uuid();
            $addr = json_encode([
                'name' => $name, 'email' => $email,
                'phone' => trim($_POST['phone'] ?? ''),
                'address' => trim($_POST['address'] ?? ''),
                'city' => trim($_POST['city'] ?? ''),
                'postcode' => trim($_POST['postcode'] ?? ''),
                'country' => trim($_POST['country'] ?? ''),
            ], JSON_UNESCAPED_UNICODE);

            db()->beginTransaction();
            try {
                // Atomic guarded decrement — if another checkout beat us to the last
                // units between the read above and here, rowCount() is 0 and we abort.
                $decStmt = db()->prepare(
                    'UPDATE ' . tbl('products') . ' SET stock_qty = stock_qty - ? WHERE id = ? AND stock_qty >= ?'
                );
                foreach ($lines as $ln) {
                    $decStmt->execute([$ln['qty'], $ln['product_id'], $ln['qty']]);
                    if ($decStmt->rowCount() === 0) {
                        throw new RuntimeException('out_of_stock');
                    }
                }

                db()->prepare(
                    'INSERT INTO ' . tbl('orders') .
                    ' (id,order_number,customer_id,status,subtotal,shipping,total,currency,shipping_address) VALUES (?,?,?,?,?,?,?,?,?)'
                )->execute([$orderId, order_number(), $u['id'] ?? null, 'pending', $subtotal, $shipping, $total, 'EUR', $addr]);

                $insItem = db()->prepare('INSERT INTO ' . tbl('order_items') . ' (id,order_id,product_id,name_snapshot,unit_price_snapshot,qty) VALUES (?,?,?,?,?,?)');
                foreach ($lines as $ln) {
                    $insItem->execute([uuid(), $orderId, $ln['product_id'], $ln['name'], $ln['price'], $ln['qty']]);
                }
                db()->prepare('INSERT INTO ' . tbl('order_tracking') . ' (id,order_id,status,note) VALUES (?,?,?,?)')
                    ->execute([uuid(), $orderId, 'pending', 'Order placed']);

                db()->commit();

                $num = db()->prepare('SELECT order_number FROM ' . tbl('orders') . ' WHERE id = ?');
                $num->execute([$orderId]); $orderNo = $num->fetchColumn();
                cart_clear();
                $_SESSION['last_order'] = $orderNo;
                redirect('/checkout.php?done=' . urlencode($orderNo));
            } catch (RuntimeException $e) {
                db()->rollBack();
                $error = 'One or more items sold out while you were checking out. Please review your cart.';
            }
        }
    }
}

$pageTitle = 'Checkout';
require __DIR__ . '/partials/header.php';
echo recaptcha_script();

if (isset($_GET['done'])):
?>
<div class="max-w-xl mx-auto px-5 py-16 text-center">
  <div class="text-goldink tracking-[0.3em] text-xs uppercase mb-3">Thank you</div>
  <h1 class="font-serif text-4xl mb-3">Order placed</h1>
  <p class="text-ink/70">Your order <span class="font-mono font-medium"><?= h($_GET['done']) ?></span> has been received. We'll be in touch by email.</p>
  <div class="mt-6 flex gap-3 justify-center">
    <a href="<?= url('/track.php?order=' . urlencode($_GET['done'])) ?>" class="px-5 py-2.5 rounded-full border border-line">Track order</a>
    <a href="<?= url('/shop.php') ?>" class="px-5 py-2.5 rounded-full bg-ink text-paper">Continue shopping</a>
  </div>
</div>
<?php else: ?>
<div class="max-w-4xl mx-auto px-5 py-10">
  <?php if ($notices): ?>
    <div class="rounded-lg px-4 py-3 text-sm bg-amber-50 text-amber-800 border border-amber-200 mb-6">
      <ul class="list-disc pl-4 space-y-1">
        <?php foreach ($notices as $n): ?><li><?= h($n) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
<div class="grid md:grid-cols-5 gap-8">
  <form id="checkoutForm" method="post" class="md:col-span-3 bg-white border border-line rounded-2xl p-6 space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="place">
    <h1 class="font-serif text-2xl mb-2">Shipping details</h1>
    <?php if ($error): ?><div class="rounded-lg px-4 py-3 text-sm bg-red-50 text-red-800 border border-red-200"><?= h($error) ?></div><?php endif; ?>
    <div class="grid grid-cols-2 gap-4">
      <div><label class="block text-sm mb-1">Full name</label><input name="name" required value="<?= h($u['full_name'] ?? '') ?>" class="w-full px-3 py-2.5 rounded-lg border border-line"></div>
      <div><label class="block text-sm mb-1">Email</label><input name="email" type="email" required value="<?= h($u['email'] ?? '') ?>" class="w-full px-3 py-2.5 rounded-lg border border-line"></div>
    </div>
    <div><label class="block text-sm mb-1">Phone</label><input name="phone" value="<?= h($u['phone'] ?? '') ?>" class="w-full px-3 py-2.5 rounded-lg border border-line"></div>
    <div><label class="block text-sm mb-1">Address</label><input name="address" required class="w-full px-3 py-2.5 rounded-lg border border-line"></div>
    <div class="grid grid-cols-3 gap-4">
      <div><label class="block text-sm mb-1">City</label><input name="city" required class="w-full px-3 py-2.5 rounded-lg border border-line"></div>
      <div><label class="block text-sm mb-1">Postcode</label><input name="postcode" class="w-full px-3 py-2.5 rounded-lg border border-line"></div>
      <div><label class="block text-sm mb-1">Country</label><input name="country" value="Cyprus" class="w-full px-3 py-2.5 rounded-lg border border-line"></div>
    </div>
    <button class="w-full py-3 rounded-full bg-ink text-paper hover:bg-goldink transition">Place order</button>
    <p class="text-xs text-ink/40 text-center">Payment on delivery. Card payments coming soon.</p>
  </form>

  <aside class="md:col-span-2 bg-white border border-line rounded-2xl p-6 h-fit">
    <h2 class="font-serif text-xl mb-4">Order summary</h2>
    <?php foreach ($lines as $ln): ?>
      <div class="flex justify-between text-sm py-1.5 border-b border-line/60">
        <span><?= h($ln['name']) ?> <span class="text-ink/40">× <?= $ln['qty'] ?></span></span>
        <span><?= money($ln['price'] * $ln['qty']) ?></span>
      </div>
    <?php endforeach; ?>
    <div class="flex justify-between text-sm mt-3"><span class="text-ink/50">Subtotal</span><span><?= money($subtotal) ?></span></div>
    <div class="flex justify-between text-sm"><span class="text-ink/50">Shipping</span><span><?= $shipping > 0 ? money($shipping) : 'Free' ?></span></div>
    <div class="flex justify-between font-medium mt-2 pt-2 border-t border-line"><span>Total</span><span><?= money($total) ?></span></div>
  </aside>
</div>
</div>
<?= recaptcha_form_js('checkoutForm', 'checkout') ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php';
