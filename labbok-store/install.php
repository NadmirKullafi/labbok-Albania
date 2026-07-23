<?php
require __DIR__ . '/app.php';

// One-time bootstrap: create the first Superadmin. Disabled automatically once
// any superadmin exists, so it can't be abused later.
$schemaReady = true;
$haveSuperadmin = false;
try {
    $haveSuperadmin = (bool) db()->query(
        'SELECT 1 FROM ' . tbl('users') . " WHERE role='superadmin' LIMIT 1"
    )->fetchColumn();
} catch (Throwable $e) {
    $schemaReady = false;
}

$error = null;
if ($schemaReady && !$haveSuperadmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Your session expired. Please try again.';
    } else {
        [$ok, $res] = register_user(
            $_POST['email'] ?? '',
            $_POST['password'] ?? '',
            $_POST['full_name'] ?? ''
        );
        if ($ok) {
            $id = $res;
            db()->prepare('UPDATE ' . tbl('users') . " SET role='superadmin' WHERE id = ?")->execute([$id]);
            // Sign in through complete_login() like every other login path, NOT via a bare
            // $_SESSION['user_id'] assignment: this is the highest-privilege transition in
            // the app, and complete_login() rotates the session id (session_regenerate_id)
            // so a fixed/planted session id cannot ride into a superadmin session, and it
            // records the sign-in in login activity so the audit trail has no opening gap.
            $newUser = db()->prepare('SELECT id, email FROM ' . tbl('users') . ' WHERE id = ? LIMIT 1');
            $newUser->execute([$id]);
            $u = $newUser->fetch();
            $_SESSION['user_id'] = $id; // set first so audit_log attributes the role change
            audit_log('create', 'user', $id, ['role' => ['old' => 'customer', 'new' => 'superadmin']]);
            complete_login($u ?: ['id' => $id, 'email' => $_POST['email'] ?? '']);
            flash('Superadmin created. You are signed in.');
            redirect('/admin/index.php');
        }
        $error = $res;
    }
}

$pageTitle = 'Install';
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-md mx-auto px-5 py-14">
  <h1 class="font-serif text-3xl mb-1">First-time setup</h1>

  <?php if (!$schemaReady): ?>
    <div class="rounded-lg px-4 py-3 text-sm bg-amber-50 text-amber-900 border border-amber-200 mt-4">
      Database tables not found. In phpMyAdmin, import <code>database/labbok_schema.sql</code>
      first (it creates the <code>labbok</code> database and all <code>labbok_</code> tables),
      then reload this page.
    </div>
  <?php elseif ($haveSuperadmin): ?>
    <div class="rounded-lg px-4 py-3 text-sm bg-green-50 text-green-800 border border-green-200 mt-4">
      Setup is already complete — a Superadmin exists. For safety this installer is now disabled.
      <a class="text-goldink underline" href="<?= url('/auth/login.php') ?>">Sign in</a>.
    </div>
  <?php else: ?>
    <p class="text-sm text-ink/60 mb-6">Create the owner account. This becomes the Superadmin with full access.</p>
    <?php if ($error): ?>
      <div class="rounded-lg px-4 py-3 text-sm bg-red-50 text-red-800 border border-red-200 mb-4"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="post" class="space-y-4">
      <?= csrf_field() ?>
      <div>
        <label class="block text-sm mb-1">Full name</label>
        <input name="full_name" type="text" required class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
      </div>
      <div>
        <label class="block text-sm mb-1">Email</label>
        <input name="email" type="email" required class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
      </div>
      <div>
        <label class="block text-sm mb-1">Password <span class="text-ink/40">(min 8 characters)</span></label>
        <input name="password" type="password" required minlength="8" class="w-full px-3 py-2.5 rounded-lg border border-line focus:border-gold focus:outline-none">
      </div>
      <button class="w-full py-2.5 rounded-full bg-ink text-paper hover:bg-goldink transition">Create Superadmin</button>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php';
