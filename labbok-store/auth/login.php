<?php
require __DIR__ . '/../app.php';

if (is_logged_in()) redirect('/account/index.php');

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Your session expired. Please try again.';
    } else {
        [$ok, $res] = login_user($_POST['email'] ?? '', $_POST['password'] ?? '');
        if ($ok) {
            flash('Welcome back.');
            redirect(is_staff() ? '/admin/index.php' : '/account/index.php');
        }
        $error = $res;
    }
}
$pageTitle = 'Sign in';
require __DIR__ . '/../partials/header.php';
?>
<div class="max-w-md mx-auto px-5 py-14">
  <h1 class="font-serif text-3xl mb-1">Sign in</h1>
  <p class="text-sm text-ink/60 mb-6">Access your LABBOK account.</p>

  <?php if ($error): ?>
    <div class="rounded-lg px-4 py-3 text-sm bg-red-50 text-red-800 border border-red-200 mb-4"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="post" class="space-y-4">
    <?= csrf_field() ?>
    <div>
      <label class="block text-sm mb-1">Email</label>
      <input name="email" type="email" required autofocus
             class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
    </div>
    <div>
      <label class="block text-sm mb-1">Password</label>
      <input name="password" type="password" required
             class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
    </div>
    <button class="w-full py-2.5 rounded-full bg-ink text-paper hover:bg-goldink transition">Sign in</button>
  </form>

  <p class="text-sm text-ink/60 mt-5">
    No account? <a href="<?= url('/auth/register.php') ?>" class="text-goldink underline">Create one</a>
  </p>
</div>
<?php require __DIR__ . '/../partials/footer.php';
