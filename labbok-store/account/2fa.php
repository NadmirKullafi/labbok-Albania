<?php
require __DIR__ . '/../app.php';
require_login();
require_csrf();
$u = current_user();

$error = null;

if (($_POST['action'] ?? '') === 'enable') {
    $secret = $_SESSION['2fa_setup_secret'] ?? '';
    if ($secret && totp_verify($secret, $_POST['code'] ?? '')) {
        db()->prepare('UPDATE ' . tbl('users') . ' SET two_factor_secret = ?, two_factor_enabled = 1 WHERE id = ?')
            ->execute([$secret, $u['id']]);
        audit_log('update', 'user', $u['id'], ['two_factor_enabled' => ['old' => 0, 'new' => 1]]);
        unset($_SESSION['2fa_setup_secret']);
        flash('Two-factor authentication is now enabled.');
        redirect('/account/index.php');
    }
    $error = 'That code was not correct. Scan the QR again and retry.';
}

if (($_POST['action'] ?? '') === 'disable') {
    db()->prepare('UPDATE ' . tbl('users') . ' SET two_factor_secret = NULL, two_factor_enabled = 0 WHERE id = ?')->execute([$u['id']]);
    audit_log('update', 'user', $u['id'], ['two_factor_enabled' => ['old' => 1, 'new' => 0]]);
    flash('Two-factor authentication disabled.');
    redirect('/account/index.php');
}

$enabled = !empty($u['two_factor_enabled']);
if (!$enabled) {
    // fresh secret for this setup attempt (kept in session until confirmed)
    if (empty($_SESSION['2fa_setup_secret'])) $_SESSION['2fa_setup_secret'] = totp_secret();
    $secret = $_SESSION['2fa_setup_secret'];
    $otpauth = totp_uri($secret, $u['email']);
}

$pageTitle = 'Two-factor authentication';
require __DIR__ . '/../partials/header.php';
?>
<div class="max-w-md mx-auto px-5 py-12">
  <a href="<?= url('/account/index.php') ?>" class="text-sm text-goldink underline">← Back to account</a>
  <h1 class="font-serif text-3xl mt-2 mb-4">Two-factor authentication</h1>

  <?php if ($error): ?>
    <div class="rounded-lg px-4 py-3 text-sm bg-red-50 text-red-800 border border-red-200 mb-4"><?= h($error) ?></div>
  <?php endif; ?>

  <?php if ($enabled): ?>
    <div class="bg-white border border-line rounded-2xl p-6">
      <p class="text-green-700 font-medium mb-2">2FA is enabled.</p>
      <p class="text-sm text-ink/60 mb-4">Your account asks for a 6-digit code at sign-in.</p>
      <form method="post" onsubmit="return confirm('Disable two-factor authentication?')">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="disable">
        <button class="text-red-600 underline text-sm">Disable 2FA</button>
      </form>
    </div>
  <?php else: ?>
    <div class="bg-white border border-line rounded-2xl p-6">
      <ol class="text-sm text-ink/70 space-y-2 mb-4 list-decimal list-inside">
        <li>Install an authenticator app (Google Authenticator, Authy, 1Password…).</li>
        <li>Scan this QR code, or enter the key manually.</li>
        <li>Enter the 6-digit code it shows to confirm.</li>
      </ol>
      <div class="flex flex-col items-center my-5">
        <div id="qrcode"></div>
        <code class="mt-3 text-xs bg-paper px-2 py-1 rounded border border-line"><?= h($secret) ?></code>
      </div>
      <form method="post" class="space-y-3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="enable">
        <input name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" required placeholder="123456"
               class="w-full px-3 py-2.5 rounded-lg border border-line text-center text-xl tracking-[0.3em] focus:border-gold focus:outline-none">
        <button class="w-full py-2.5 rounded-full bg-ink text-paper hover:bg-goldink transition">Enable 2FA</button>
      </form>
    </div>
    <script src="https://cdn.jsdelivr.net/gh/davidshimjs/qrcodejs/qrcode.min.js"></script>
    <script>
      new QRCode(document.getElementById('qrcode'), { text: <?= json_encode($otpauth) ?>, width: 168, height: 168 });
    </script>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../partials/footer.php';
