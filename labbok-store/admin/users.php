<?php
require __DIR__ . '/../app.php';
require_role(['admin', 'superadmin']);
require_csrf();

$me = current_user();

/** Whether the current actor may move a user from $from role to $to role. */
function may_change_role(string $from, string $to): bool
{
    $r = user_role();
    if ($r === 'superadmin') return true;
    if ($r === 'admin') {
        return in_array($from, ['customer', 'sales'], true) && in_array($to, ['customer', 'sales'], true);
    }
    return false;
}

$error = null;

if (($_POST['action'] ?? '') === 'role') {
    $uid = $_POST['id'] ?? '';
    $to  = $_POST['role'] ?? 'customer';
    $cur = db()->prepare('SELECT id, email, role FROM ' . tbl('users') . ' WHERE id = ?');
    $cur->execute([$uid]);
    $target = $cur->fetch();
    if (!$target || !in_array($to, ROLES, true)) {
        $error = 'Invalid request.';
    } elseif (!may_change_role($target['role'], $to)) {
        $error = 'You do not have permission to set that role.';
    } else {
        // last-superadmin guard
        if ($target['role'] === 'superadmin' && $to !== 'superadmin') {
            $n = (int) db()->query('SELECT COUNT(*) FROM ' . tbl('users') . " WHERE role='superadmin'")->fetchColumn();
            if ($n <= 1) $error = 'Cannot demote the last superadmin.';
        }
        if (!$error) {
            db()->prepare('UPDATE ' . tbl('users') . ' SET role = ? WHERE id = ?')->execute([$to, $uid]);
            audit_log('update', 'user', $uid, ['role' => ['old' => $target['role'], 'new' => $to]]);
            flash('Role updated for ' . $target['email'] . '.');
            redirect('/admin/users.php');
        }
    }
}

if (($_POST['action'] ?? '') === 'create_staff') {
    $role = $_POST['role'] ?? 'sales';
    if (!may_change_role('customer', $role)) {
        $error = 'You cannot create a user with that role.';
    } else {
        [$ok, $res] = register_user($_POST['email'] ?? '', $_POST['password'] ?? '', $_POST['full_name'] ?? '');
        if (!$ok) {
            $error = $res;
        } else {
            db()->prepare('UPDATE ' . tbl('users') . ' SET role = ? WHERE id = ?')->execute([$role, $res]);
            audit_log('insert', 'user', $res, ['role' => ['old' => 'customer', 'new' => $role]]);
            flash('Staff account created.');
            redirect('/admin/users.php');
        }
    }
}

$users = db()->query('SELECT id, email, full_name, role, created_at FROM ' . tbl('users') . ' ORDER BY FIELD(role,\'superadmin\',\'admin\',\'sales\',\'customer\'), email')->fetchAll();
$assignable = user_role() === 'superadmin' ? ['customer', 'sales', 'admin', 'superadmin'] : ['customer', 'sales'];

$pageTitle = 'Staff & users';
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="max-w-5xl mx-auto px-5 py-8">
  <h1 class="font-serif text-3xl mb-6">Staff &amp; users</h1>
  <?php if ($error): ?>
    <div class="rounded-lg px-4 py-3 text-sm bg-red-50 text-red-800 border border-red-200 mb-4"><?= h($error) ?></div>
  <?php endif; ?>

  <section class="bg-white border border-line rounded-2xl p-5 mb-6">
    <h2 class="font-serif text-xl mb-3">Create staff account</h2>
    <form method="post" class="flex flex-wrap items-end gap-3">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_staff">
      <div><label class="block text-sm mb-1">Name</label><input name="full_name" required class="px-3 py-2 rounded-lg border border-line"></div>
      <div><label class="block text-sm mb-1">Email</label><input name="email" type="email" required class="px-3 py-2 rounded-lg border border-line"></div>
      <div><label class="block text-sm mb-1">Password</label><input name="password" type="password" required minlength="8" class="px-3 py-2 rounded-lg border border-line"></div>
      <div>
        <label class="block text-sm mb-1">Role</label>
        <select name="role" class="px-3 py-2 rounded-lg border border-line">
          <?php foreach (array_diff($assignable, ['customer']) as $r): ?><option value="<?= $r ?>"><?= ucfirst($r) ?></option><?php endforeach; ?>
        </select>
      </div>
      <button class="px-4 py-2 rounded-full bg-ink text-paper text-sm hover:bg-goldink">Create</button>
    </form>
    <p class="text-xs text-ink/40 mt-2"><?= user_role() === 'admin' ? 'As an admin you can create and manage Sales accounts only.' : 'As superadmin you can manage every role.' ?></p>
  </section>

  <div class="bg-white border border-line rounded-2xl overflow-hidden">
    <table class="w-full text-sm">
      <thead class="text-left text-ink/50 border-b border-line bg-paper/50">
        <tr><th class="px-4 py-3">Email</th><th>Name</th><th>Role</th><th>Joined</th></tr>
      </thead>
      <tbody>
      <?php foreach ($users as $usr): ?>
        <?php $editable = may_change_role($usr['role'], $usr['role'] === 'customer' ? 'sales' : 'customer') || user_role() === 'superadmin'; ?>
        <tr class="border-b border-line/60">
          <td class="px-4 py-3"><?= h($usr['email']) ?><?= $usr['id'] === $me['id'] ? ' <span class="text-ink/40">(you)</span>' : '' ?></td>
          <td class="text-ink/60"><?= h($usr['full_name'] ?: '—') ?></td>
          <td>
            <?php if ($editable && $usr['id'] !== $me['id']): ?>
              <form method="post" class="flex items-center gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="role">
                <input type="hidden" name="id" value="<?= h($usr['id']) ?>">
                <select name="role" class="px-2 py-1 rounded-lg border border-line text-sm">
                  <?php foreach ($assignable as $r): ?>
                    <option value="<?= $r ?>" <?= $usr['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="text-goldink underline text-xs">Set</button>
              </form>
            <?php else: ?>
              <span class="px-2 py-0.5 rounded-full bg-paper border border-line text-xs"><?= h($usr['role']) ?></span>
            <?php endif; ?>
          </td>
          <td class="text-ink/50"><?= h(date('d M Y', strtotime($usr['created_at']))) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../partials/footer.php';
