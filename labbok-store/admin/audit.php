<?php
require __DIR__ . '/../app.php';
require_role(['admin', 'superadmin']);

// Admins never see superadmin actions.
$where = user_role() === 'admin' ? " WHERE a.actor_role <> 'superadmin' " : '';
$rows = db()->query(
    'SELECT a.action, a.entity_type, a.entity_id, a.actor_role, a.changes, a.ip, a.created_at,
            u.email AS actor_email
     FROM ' . tbl('audit_log') . ' a
     LEFT JOIN ' . tbl('users') . ' u ON u.id = a.actor_id'
    . $where .
    ' ORDER BY a.created_at DESC LIMIT 300'
)->fetchAll();

$pageTitle = 'Audit log';
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="max-w-6xl mx-auto px-5 py-8">
  <h1 class="font-serif text-3xl mb-2">Audit log</h1>
  <p class="text-sm text-ink/60 mb-6">Every create / update / delete, with who did it and what changed.
    <?= user_role() === 'admin' ? 'Superadmin actions are hidden from admins.' : '' ?></p>

  <div class="bg-white border border-line rounded-2xl overflow-hidden">
    <table class="w-full text-sm">
      <thead class="text-left text-ink/50 border-b border-line bg-paper/50">
        <tr><th class="px-4 py-3">When</th><th>Who</th><th>Action</th><th>Entity</th><th>Changes</th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $a): ?>
        <tr class="border-b border-line/60 align-top">
          <td class="px-4 py-3 text-ink/50 whitespace-nowrap"><?= h(date('d M H:i', strtotime($a['created_at']))) ?></td>
          <td><?= h($a['actor_email'] ?: 'system') ?> <span class="text-ink/40">(<?= h($a['actor_role'] ?: '—') ?>)</span></td>
          <td><span class="px-2 py-0.5 rounded-full bg-paper border border-line text-xs"><?= h($a['action']) ?></span></td>
          <td class="text-ink/60"><?= h($a['entity_type']) ?></td>
          <td class="text-ink/60">
            <?php
              $c = $a['changes'] ? json_decode($a['changes'], true) : null;
              if (is_array($c)) {
                  $bits = [];
                  foreach ($c as $field => $vals) {
                      if (is_array($vals) && array_key_exists('new', $vals)) {
                          $old = $vals['old'] ?? null;
                          $bits[] = h($field) . ': ' . ($old !== null ? '<span class="text-ink/40">' . h((string) $old) . '</span> → ' : '') . h((string) ($vals['new'] ?? '∅'));
                      } else {
                          $bits[] = h($field);
                      }
                  }
                  echo '<span class="text-xs">' . implode('<br>', array_slice($bits, 0, 6)) . '</span>';
              } else {
                  echo '<span class="text-ink/30">—</span>';
              }
            ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="px-4 py-6 text-ink/50">No audit entries yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../partials/footer.php';
