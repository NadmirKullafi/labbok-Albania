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

<!-- Page header -->
<div class="border-b border-line bg-white">
  <div class="max-w-[1400px] mx-auto px-6 py-12 text-center">
    <p class="text-[11px] uppercase tracking-[0.15em] text-ink/40 mb-3">Get in touch</p>
    <h1 class="font-serif font-light text-[2.2rem] text-ink">Contact us</h1>
  </div>
</div>

<div class="max-w-[1400px] mx-auto px-6 py-16">
  <div class="grid md:grid-cols-[1fr_480px] gap-16">

    <!-- Info column -->
    <div>
      <p class="text-[11px] uppercase tracking-[0.15em] text-ink/40 mb-6">La Maison</p>
      <h2 class="font-serif font-light text-[1.5rem] text-ink mb-6">We'd love to hear from you</h2>
      <div class="space-y-5 text-[14px] text-ink/65 leading-relaxed">
        <p>Whether you have a question about our products, your order, or simply want to learn more about our formulations — our team is here to help.</p>
        <p>Prefer live chat? Use the chat widget in the corner during business hours.</p>
      </div>

      <div class="mt-10 space-y-4 text-[13px] text-ink/60">
        <div class="flex items-start gap-3">
          <span class="text-[11px] uppercase tracking-[0.1em] font-semibold text-ink min-w-[80px] pt-px">Brand</span>
          <span>Apus Pharm Limited, Republic of Cyprus</span>
        </div>
        <div class="flex items-start gap-3">
          <span class="text-[11px] uppercase tracking-[0.1em] font-semibold text-ink min-w-[80px] pt-px">Hours</span>
          <span>Mon–Fri, 9:00 – 17:00 EET</span>
        </div>
      </div>
    </div>

    <!-- Form column -->
    <div>
      <?php if ($sent): ?>
        <div class="border border-green-200 bg-green-50 px-5 py-4 text-[14px] text-green-800 mb-6">
          Thank you — your message has been sent. We'll reply by email.
        </div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="border border-red-200 bg-red-50 px-5 py-4 text-[14px] text-red-800 mb-6"><?= h($error) ?></div>
      <?php endif; ?>

      <form id="contactForm" method="post" class="space-y-5">
        <?= csrf_field() ?>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-[11px] uppercase tracking-[0.1em] font-semibold text-ink mb-2">Name</label>
            <input name="name" required class="w-full px-4 py-3 border border-line text-[14px] text-ink focus:outline-none focus:border-ink transition-colors bg-white">
          </div>
          <div>
            <label class="block text-[11px] uppercase tracking-[0.1em] font-semibold text-ink mb-2">Email</label>
            <input name="email" type="email" required class="w-full px-4 py-3 border border-line text-[14px] text-ink focus:outline-none focus:border-ink transition-colors bg-white">
          </div>
        </div>
        <div>
          <label class="block text-[11px] uppercase tracking-[0.1em] font-semibold text-ink mb-2">Subject</label>
          <input name="subject" class="w-full px-4 py-3 border border-line text-[14px] text-ink focus:outline-none focus:border-ink transition-colors bg-white">
        </div>
        <div>
          <label class="block text-[11px] uppercase tracking-[0.1em] font-semibold text-ink mb-2">Message</label>
          <textarea name="body" rows="6" required class="w-full px-4 py-3 border border-line text-[14px] text-ink focus:outline-none focus:border-ink transition-colors bg-white resize-none"></textarea>
        </div>
        <button class="w-full py-4 bg-ink text-white text-[12px] uppercase tracking-[0.12em] font-semibold hover:bg-ink/80 transition-colors">
          Send message
        </button>
      </form>
    </div>

  </div>
</div>

<?= recaptcha_form_js('contactForm', 'contact') ?>
<?php require __DIR__ . '/partials/footer.php';
