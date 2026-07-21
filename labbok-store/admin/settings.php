<?php
require __DIR__ . '/../app.php';
require_role(['admin', 'superadmin']);
require_csrf();

$CURRENCIES = ['ALL' => 'Albanian Lek (L)', 'EUR' => 'Euro (€)'];
$SEASONS = season_meta();

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currency = in_array($_POST['currency'] ?? '', array_keys($CURRENCIES), true) ? $_POST['currency'] : store_currency();
    $flat     = max(0, (float) ($_POST['shipping_flat'] ?? 0));
    $free     = max(0, (float) ($_POST['free_shipping_threshold'] ?? 0));
    $seasonRaw = (string) ($_POST['season_override'] ?? '');
    $season    = array_key_exists($seasonRaw, $SEASONS) ? $seasonRaw : '';

    $before = [
        'currency'                => store_currency(),
        'shipping_flat'           => setting('shipping_flat'),
        'free_shipping_threshold' => setting('free_shipping_threshold'),
        'season_override'         => setting('season_override', ''),
    ];
    set_setting('currency', $currency);
    set_setting('shipping_flat', $flat);
    set_setting('free_shipping_threshold', $free);
    set_setting('season_override', $season);

    $after = ['currency' => $currency, 'shipping_flat' => (string) $flat, 'free_shipping_threshold' => (string) $free, 'season_override' => $season];
    $changes = [];
    foreach ($after as $k => $v) {
        if ((string) $before[$k] !== (string) $v) $changes[$k] = ['old' => $before[$k], 'new' => $v];
    }
    if ($changes) audit_log('update', 'settings', 'store', $changes);
    flash('Settings saved.');
    redirect('/admin/settings.php');
}

$currency = store_currency();
$flat     = (float) setting('shipping_flat', 300);
$free     = (float) setting('free_shipping_threshold', 5000);
$seasonOverride = (string) setting('season_override', '');

$pageTitle = 'Settings';
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="max-w-2xl mx-auto px-5 py-8">
  <h1 class="font-serif text-3xl mb-2">Store settings</h1>
  <p class="text-sm text-ink/50 mb-6">Currency and shipping rules used across the storefront and checkout.</p>

  <form method="post" class="space-y-6 bg-white border border-line rounded-2xl p-6">
    <?= csrf_field() ?>

    <div>
      <label class="block text-sm mb-1">Display currency</label>
      <select name="currency" class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
        <?php foreach ($CURRENCIES as $code => $label): ?>
          <option value="<?= h($code) ?>" <?= $currency === $code ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
      </select>
      <p class="text-xs text-ink/40 mt-1">Prices are stored as plain numbers; this only changes how they are formatted.</p>
    </div>

    <div>
      <label class="block text-sm mb-1">Homepage season</label>
      <select name="season_override" class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
        <option value="" <?= $seasonOverride === '' ? 'selected' : '' ?>>
          Automatic (currently <?= h($SEASONS[season_for_month((int) date('n'))]['label']) ?>)
        </option>
        <?php foreach ($SEASONS as $key => $meta): ?>
          <option value="<?= h($key) ?>" <?= $seasonOverride === $key ? 'selected' : '' ?>><?= h($meta['label']) ?></option>
        <?php endforeach; ?>
      </select>
      <p class="text-xs text-ink/40 mt-1">
        Controls the homepage hero image and headline. Leave on Automatic to follow the calendar;
        pin a season to launch a campaign early or preview one.
      </p>
    </div>

    <hr class="border-line">
    <p class="text-sm font-medium">Shipping</p>

    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block text-sm mb-1">Flat shipping fee</label>
        <input name="shipping_flat" type="number" step="1" min="0" value="<?= h((string) $flat) ?>"
               class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
        <p class="text-xs text-ink/40 mt-1">Charged per order. Currently <?= money($flat, $currency) ?>.</p>
      </div>
      <div>
        <label class="block text-sm mb-1">Free shipping over</label>
        <input name="free_shipping_threshold" type="number" step="1" min="0" value="<?= h((string) $free) ?>"
               class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
        <p class="text-xs text-ink/40 mt-1"><?= $free > 0 ? 'Orders at/above ' . money($free, $currency) . ' ship free.' : 'Set to 0 to disable free shipping.' ?></p>
      </div>
    </div>

    <div class="rounded-lg bg-mist px-4 py-3 text-sm text-ink/70">
      <strong>Preview:</strong>
      a <?= money(2000, $currency) ?> order pays <?= money(shipping_for(2000), $currency) ?> shipping;
      a <?= money(max($free, 6000), $currency) ?> order pays <?= money(shipping_for(max($free, 6000)), $currency) ?>.
    </div>

    <button class="px-5 py-2.5 rounded-full bg-ink text-paper hover:bg-goldink transition">Save settings</button>
  </form>
</div>
<?php require __DIR__ . '/../partials/footer.php';
