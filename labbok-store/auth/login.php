<?php
require __DIR__ . '/../app.php';

if (is_logged_in()) redirect('/account/index.php');

$error = null;
$step = isset($_SESSION['2fa_pending']) ? '2fa' : 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Your session expired. Please try again.';
    } elseif (($_POST['action'] ?? '') === '2fa') {
        // Step 2 — verify the TOTP code
        $uid = $_SESSION['2fa_pending'] ?? '';
        $s = db()->prepare('SELECT * FROM ' . tbl('users') . ' WHERE id = ? LIMIT 1');
        $s->execute([$uid]);
        $u = $s->fetch();
        if ($u && $u['two_factor_secret'] && totp_verify($u['two_factor_secret'], $_POST['code'] ?? '')) {
            complete_login($u);
            flash('Welcome back.');
            redirect(is_staff() ? '/admin/index.php' : '/account/index.php');
        }
        $error = 'Invalid authentication code.';
        $step = '2fa';
    } else {
        // Step 1 — email + password
        if (!recaptcha_verify($_POST['recaptcha_token'] ?? null, 'login')) {
            $error = 'Verification failed. Please try again.';
        } else {
            [$ok, $res] = verify_credentials($_POST['email'] ?? '', $_POST['password'] ?? '');
            if (!$ok) {
                $error = $res;
            } elseif (!empty($res['two_factor_enabled'])) {
                $_SESSION['2fa_pending'] = $res['id'];
                log_login($res['id'], $res['email'], '2fa_challenge');
                $step = '2fa';
            } else {
                complete_login($res);
                flash('Welcome back.');
                redirect(is_staff() ? '/admin/index.php' : '/account/index.php');
            }
        }
    }
}

$pageTitle = 'Sign in';
require __DIR__ . '/../partials/header.php';
echo recaptcha_script();
?>
<div class="max-w-md mx-auto px-5 py-14">
  <?php if ($error): ?>
    <div class="rounded-lg px-4 py-3 text-sm bg-red-50 text-red-800 border border-red-200 mb-4"><?= h($error) ?></div>
  <?php endif; ?>

  <?php if ($step === '2fa'): ?>
    <h1 class="font-serif text-3xl mb-1">Two-factor authentication</h1>
    <p class="text-sm text-ink/60 mb-6">Enter the 6-digit code from your authenticator app.</p>
    <form method="post" class="space-y-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="2fa">
      <input name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autofocus required
             class="w-full px-3 py-2.5 rounded-lg border border-line text-center text-2xl tracking-[0.4em] focus:border-gold focus:outline-none">
      <button class="w-full py-2.5 rounded-full bg-clay text-paper hover:bg-goldink transition">Verify</button>
    </form>
    <p class="text-sm text-ink/60 mt-5"><a href="<?= url('/auth/logout.php') ?>" class="text-goldink underline">Cancel</a></p>
  <?php else: ?>
    <h1 class="font-serif text-3xl mb-1">Sign in</h1>
    <p class="text-sm text-ink/60 mb-6">Access your LABBOK account.</p>
    <form id="loginForm" method="post" class="space-y-4">
      <?= csrf_field() ?>
      <div>
        <label class="block text-sm mb-1">Email</label>
        <input name="email" type="email" required autofocus class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
      </div>
      <div>
        <label class="block text-sm mb-1">Password</label>
        <input name="password" type="password" required class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
      </div>
      <button class="w-full py-2.5 rounded-full bg-clay text-paper hover:bg-goldink transition">Sign in</button>
    </form>
    <p class="text-sm text-ink/60 mt-5">No account? <a href="<?= url('/auth/register.php') ?>" class="text-goldink underline">Create one</a></p>
    <?= recaptcha_form_js('loginForm', 'login') ?>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../partials/footer.php';
