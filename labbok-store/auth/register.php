<?php
require __DIR__ . '/../app.php';

if (is_logged_in()) redirect('/account/index.php');

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Your session expired. Please try again.';
    } elseif (!recaptcha_verify($_POST['recaptcha_token'] ?? null, 'register')) {
        $error = 'Verification failed. Please try again.';
    } else {
        [$ok, $res] = register_user(
            $_POST['email'] ?? '',
            $_POST['password'] ?? '',
            $_POST['full_name'] ?? '',
            $_POST['phone'] ?? null
        );
        if ($ok) {
            login_user($_POST['email'], $_POST['password']);
            flash('Account created — welcome to LABBOK.');
            redirect('/account/index.php');
        }
        $error = $res;
    }
}
$pageTitle = 'Create account';
require __DIR__ . '/../partials/header.php';
echo recaptcha_script();
?>
<div class="max-w-md mx-auto px-5 py-14">
  <h1 class="font-serif text-3xl mb-1">Create your account</h1>
  <p class="text-sm text-ink/60 mb-6">Track orders, reorder faster, save favourites.</p>

  <?php if ($error): ?>
    <div class="rounded-lg px-4 py-3 text-sm bg-red-50 text-red-800 border border-red-200 mb-4"><?= h($error) ?></div>
  <?php endif; ?>

  <form id="registerForm" method="post" class="space-y-4">
    <?= csrf_field() ?>
    <div>
      <label class="block text-sm mb-1">Full name</label>
      <input name="full_name" type="text" required
             class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
    </div>
    <div>
      <label class="block text-sm mb-1">Email</label>
      <input name="email" type="email" required
             class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
    </div>
    <div>
      <label class="block text-sm mb-1">Phone <span class="text-ink/40">(optional)</span></label>
      <input name="phone" type="text"
             class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
    </div>
    <div>
      <label class="block text-sm mb-1">Password <span class="text-ink/40">(min 8 characters)</span></label>
      <input name="password" type="password" required minlength="8"
             class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
    </div>
    <button class="w-full py-2.5 rounded-full bg-clay text-paper hover:bg-goldink transition">Create account</button>
  </form>

  <p class="text-sm text-ink/60 mt-5">
    Already have an account? <a href="<?= url('/auth/login.php') ?>" class="text-goldink underline">Sign in</a>
  </p>
</div>
<?= recaptcha_form_js('registerForm', 'register') ?>
<?php require __DIR__ . '/../partials/footer.php';
