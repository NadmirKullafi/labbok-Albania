<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

/** Is reCAPTCHA v3 configured? */
function recaptcha_enabled(): bool
{
    return RECAPTCHA_SITE_KEY !== '' && RECAPTCHA_SECRET !== '';
}

/**
 * Verify a reCAPTCHA v3 token. Returns true when reCAPTCHA is disabled (so the
 * site keeps working without keys). Otherwise checks success + score threshold.
 */
function recaptcha_verify(?string $token, string $action = '', float $min = 0.5): bool
{
    if (!recaptcha_enabled()) {
        return true; // feature off → don't block
    }
    if (!$token) {
        return false;
    }
    $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'secret'   => RECAPTCHA_SECRET,
            'response' => $token,
            'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ]),
        CURLOPT_TIMEOUT => 8,
    ]);
    $body = curl_exec($ch);
    curl_close($ch);
    if (!is_string($body)) return false;
    $data = json_decode($body, true);
    if (!is_array($data) || empty($data['success'])) return false;
    if ($action !== '' && ($data['action'] ?? '') !== $action) return false;
    return ((float) ($data['score'] ?? 0)) >= $min;
}

/** <script> tag for the reCAPTCHA v3 library (empty when disabled). */
function recaptcha_script(): string
{
    if (!recaptcha_enabled()) return '';
    return '<script src="https://www.google.com/recaptcha/api.js?render=' . h(RECAPTCHA_SITE_KEY) . '"></script>';
}

/**
 * Inline JS that fetches a token for $action and writes it into a hidden input
 * named "recaptcha_token" inside the form with id $formId before submit.
 */
function recaptcha_form_js(string $formId, string $action): string
{
    if (!recaptcha_enabled()) return '';
    $site = h(RECAPTCHA_SITE_KEY);
    return <<<HTML
<script>
(function(){
  var f = document.getElementById('$formId');
  if (!f) return;
  f.addEventListener('submit', function(e){
    if (f.dataset.captchaDone) return;
    e.preventDefault();
    grecaptcha.ready(function(){
      grecaptcha.execute('$site', {action: '$action'}).then(function(token){
        var i = document.createElement('input');
        i.type = 'hidden'; i.name = 'recaptcha_token'; i.value = token;
        f.appendChild(i);
        f.dataset.captchaDone = '1';
        f.submit();
      });
    });
  });
})();
</script>
HTML;
}
