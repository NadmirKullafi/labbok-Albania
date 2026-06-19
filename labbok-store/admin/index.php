<?php
require __DIR__ . '/../app.php';
require_role(['sales', 'admin', 'superadmin']);
$u = current_user();

$count = function (string $table): int {
    try { return (int) db()->query('SELECT COUNT(*) FROM ' . tbl($table))->fetchColumn(); }
    catch (Throwable $e) { return 0; }
};
$stats = [
    'Products'   => $count('products'),
    'Categories' => $count('categories'),
    'Orders'     => $count('orders'),
    'Customers'  => (int) (db()->query('SELECT COUNT(*) FROM ' . tbl('users') . " WHERE role='customer'")->fetchColumn() ?: 0),
];

// recent audit, filtered: admins never see superadmin actions
$auditSql = 'SELECT a.action, a.entity_type, a.actor_role, a.created_at,
                    u.email AS actor_email
             FROM ' . tbl('audit_log') . ' a
             LEFT JOIN ' . tbl('users') . ' u ON u.id = a.actor_id ';
if (user_role() === 'admin') {
    $auditSql .= " WHERE a.actor_role <> 'superadmin' ";
}
$auditSql .= ' ORDER BY a.created_at DESC LIMIT 10';
$audit = can_view_audit() ? db()->query($auditSql)->fetchAll() : [];

$pageTitle = 'Admin';
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="max-w-6xl mx-auto px-5 py-8">
  <div class="flex items-end justify-between mb-8">
    <div>
      <h1 class="font-serif text-3xl">Admin dashboard</h1>
      <p class="text-sm text-ink/60">Signed in as <?= h($u['email']) ?> · <span class="font-medium"><?= h($u['role']) ?></span></p>
    </div>
  </div>

  <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-10">
    <?php foreach ($stats as $label => $n): ?>
      <div class="bg-white rounded-2xl border border-line p-5">
        <div class="text-3xl font-serif"><?= $n ?></div>
        <div class="text-sm text-ink/50"><?= h($label) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="grid md:grid-cols-2 gap-6">
    <section class="bg-white rounded-2xl border border-line p-6">
      <h2 class="font-serif text-xl mb-4">What you can do</h2>
      <ul class="space-y-2 text-sm">
        <li>• Record orders &amp; update tracking <span class="text-ink/40">(all staff)</span></li>
        <li>• Edit price, offers &amp; stock <span class="text-ink/40">(all staff, tracked)</span></li>
        <li class="<?= can_manage_catalog() ? '' : 'text-ink/30 line-through' ?>">• Create / delete products &amp; categories <span class="text-ink/40">(admin+)</span></li>
        <li class="<?= can_delete_order() ? '' : 'text-ink/30 line-through' ?>">• Delete orders <span class="text-ink/40">(superadmin only)</span></li>
        <li class="<?= can_view_audit() ? '' : 'text-ink/30 line-through' ?>">• View audit log <span class="text-ink/40">(admin+)</span></li>
      </ul>
      <p class="text-xs text-ink/40 mt-4">Product, order &amp; user management screens arrive in the next sub-project — this foundation enforces the roles &amp; audit behind them.</p>
    </section>

    <?php if (can_view_audit()): ?>
    <section class="bg-white rounded-2xl border border-line p-6">
      <h2 class="font-serif text-xl mb-4">Recent activity</h2>
      <?php if (!$audit): ?>
        <p class="text-sm text-ink/60">No activity recorded yet.</p>
      <?php else: ?>
        <ul class="space-y-2 text-sm">
          <?php foreach ($audit as $a): ?>
            <li class="flex justify-between gap-3 border-b border-line/60 pb-1.5">
              <span><span class="font-medium"><?= h($a['action']) ?></span> <?= h($a['entity_type']) ?>
                <span class="text-ink/40">by <?= h($a['actor_email'] ?: $a['actor_role'] ?: 'system') ?></span></span>
              <span class="text-ink/40 whitespace-nowrap"><?= h(date('d M H:i', strtotime($a['created_at']))) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../partials/footer.php';
