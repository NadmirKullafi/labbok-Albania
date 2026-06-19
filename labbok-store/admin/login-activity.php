<?php
require __DIR__ . '/../app.php';
require_role(['admin', 'superadmin']);

$rows = db()->query(
    'SELECT l.email, l.event, l.ip, l.user_agent, l.created_at, u.role
     FROM ' . tbl('login_activity') . ' l
     LEFT JOIN ' . tbl('users') . ' u ON u.id = l.user_id
     ORDER BY l.created_at DESC LIMIT 300'
)->fetchAll();

$badge = [
    'login' => 'bg-green-50 text-green-800 border-green-200',
    'logout' => 'bg-paper text-ink/60 border-line',
    'failed' => 'bg-red-50 text-red-800 border-red-200',
    '2fa_challenge' => 'bg-amber-50 text-amber-900 border-amber-200',
];

$pageTitle = 'Login activity';
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="max-w-5xl mx-auto px-5 py-8">
  <h1 class="font-serif text-3xl mb-2">Login activity</h1>
  <p class="text-sm text-ink/60 mb-6">Sign-ins, sign-outs and failed attempts.</p>

  <div class="bg-white border border-line rounded-2xl overflow-hidden">
    <table class="w-full text-sm">
      <thead class="text-left text-ink/50 border-b border-line bg-paper/50">
        <tr><th class="px-4 py-3">When</th><th>Email</th><th>Event</th><th>IP</th><th>Device</th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $l): ?>
        <tr class="border-b border-line/60">
          <td class="px-4 py-3 text-ink/50 whitespace-nowrap"><?= h(date('d M H:i', strtotime($l['created_at']))) ?></td>
          <td><?= h($l['email'] ?: '—') ?></td>
          <td><span class="px-2 py-0.5 rounded-full border text-xs <?= $badge[$l['event']] ?? 'bg-paper border-line' ?>"><?= h($l['event']) ?></span></td>
          <td class="text-ink/50"><?= h($l['ip'] ?: '—') ?></td>
          <td class="text-ink/40 text-xs truncate max-w-xs"><?= h($l['user_agent'] ?: '—') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="px-4 py-6 text-ink/50">No login activity yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../partials/footer.php';
