<?php
require __DIR__ . '/app.php';
require_csrf();

$sent = false; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!recaptcha_verify($_POST['recaptcha_token'] ?? null, 'contact')) {
        $error = 'Verification failed. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $body = trim($_POST['body'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $body === '') {
            $error = 'Please fill in your name, a valid email, and a message.';
        } else {
            db()->prepare('INSERT INTO ' . tbl('messages') . ' (id,name,email,subject,body) VALUES (?,?,?,?,?)')
                ->execute([uuid(), $name, $email, trim($_POST['subject'] ?? '') ?: null, $body]);
            $sent = true;
        }
    }
}

$pageTitle = 'Contact';
require __DIR__ . '/partials/header.php';
echo recaptcha_script();
?>
<div class="max-w-xl mx-auto px-5 py-14">
  <p class="text-goldink tracking-[0.3em] text-xs uppercase mb-3">Get in touch</p>
  <h1 class="font-serif text-5xl mb-6">Contact us</h1>

  <?php if ($sent): ?>
    <div class="rounded-lg px-4 py-3 text-sm bg-green-50 text-green-800 border border-green-200 mb-6">Thank you — your message has been sent. We'll reply by email.</div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="rounded-lg px-4 py-3 text-sm bg-red-50 text-red-800 border border-red-200 mb-6"><?= h($error) ?></div>
  <?php endif; ?>

  <form id="contactForm" method="post" class="space-y-4 bg-white border border-line rounded-2xl p-6">
    <?= csrf_field() ?>
    <div class="grid grid-cols-2 gap-4">
      <div><label class="block text-sm mb-1">Name</label><input name="name" required class="w-full px-3 py-2.5 rounded-lg border border-line"></div>
      <div><label class="block text-sm mb-1">Email</label><input name="email" type="email" required class="w-full px-3 py-2.5 rounded-lg border border-line"></div>
    </div>
    <div><label class="block text-sm mb-1">Subject</label><input name="subject" class="w-full px-3 py-2.5 rounded-lg border border-line"></div>
    <div><label class="block text-sm mb-1">Message</label><textarea name="body" rows="5" required class="w-full px-3 py-2.5 rounded-lg border border-line"></textarea></div>
    <button class="px-6 py-2.5 rounded-full bg-ink text-paper hover:bg-goldink transition">Send message</button>
  </form>
  <p class="text-sm text-ink/50 mt-4">Prefer live chat? Use the chat widget in the corner during business hours.</p>
</div>
<?= recaptcha_form_js('contactForm', 'contact') ?>
<?php require __DIR__ . '/partials/footer.php';
