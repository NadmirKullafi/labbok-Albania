<?php
require __DIR__ . '/../app.php';
require_role(['sales', 'admin', 'superadmin']);
require_csrf();

if (($_POST['action'] ?? '') === 'read') {
    db()->prepare('UPDATE ' . tbl('messages') . ' SET is_read = 1 WHERE id = ?')->execute([$_POST['id'] ?? '']);
    redirect('/admin/messages.php');
}

$rows = db()->query('SELECT * FROM ' . tbl('messages') . ' ORDER BY created_at DESC LIMIT 200')->fetchAll();

$pageTitle = 'Messages';
require __DIR__ . '/../partials/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="max-w-4xl mx-auto px-5 py-8">
  <h1 class="font-serif text-3xl mb-6">Contact messages</h1>
  <div class="space-y-3">
    <?php foreach ($rows as $m): ?>
      <div class="bg-white border border-line rounded-2xl p-5 <?= $m['is_read'] ? 'opacity-70' : '' ?>">
        <div class="flex justify-between items-start gap-3">
          <div>
            <div class="font-medium"><?= h($m['name']) ?> <span class="text-ink/40 text-sm">&lt;<?= h($m['email']) ?>&gt;</span></div>
            <?php if ($m['subject']): ?><div class="text-sm text-goldink"><?= h($m['subject']) ?></div><?php endif; ?>
          </div>
          <div class="text-right shrink-0">
            <div class="text-xs text-ink/40"><?= h(date('d M Y H:i', strtotime($m['created_at']))) ?></div>
            <?php if (!$m['is_read']): ?>
              <form method="post" class="mt-1">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="read">
                <input type="hidden" name="id" value="<?= h($m['id']) ?>">
                <button class="text-goldink underline text-xs">Mark read</button>
              </form>
            <?php else: ?><span class="text-xs text-ink/30">read</span><?php endif; ?>
          </div>
        </div>
        <p class="text-sm text-ink/80 mt-3 whitespace-pre-wrap"><?= h($m['body']) ?></p>
        <a href="mailto:<?= h($m['email']) ?>" class="text-xs text-goldink underline mt-2 inline-block">Reply by email</a>
      </div>
    <?php endforeach; ?>
    <?php if (!$rows): ?><p class="text-ink/50">No messages yet.</p><?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../partials/footer.php';
