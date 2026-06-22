<?php
declare(strict_types=1);

// Minimal TOTP (RFC 6238) implementation — no external dependencies.
// Used for staff/admin two-factor authentication.

/** Generate a random base32 secret (default 160 bits → 32 chars). */
function totp_secret(int $length = 32): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $s = '';
    for ($i = 0; $i < $length; $i++) {
        $s .= $alphabet[random_int(0, 31)];
    }
    return $s;
}

/** Decode a base32 string to raw bytes. */
function base32_decode(string $b32): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $b32 = strtoupper(rtrim($b32, '='));
    $bits = '';
    foreach (str_split($b32) as $c) {
        $pos = strpos($alphabet, $c);
        if ($pos === false) continue;
        $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $bytes = '';
    foreach (str_split($bits, 8) as $chunk) {
        if (strlen($chunk) === 8) {
            $bytes .= chr((int) bindec($chunk));
        }
    }
    return $bytes;
}

/** Compute the 6-digit TOTP code for a secret at a given time step. */
function totp_code(string $secret, ?int $timeSlice = null): string
{
    $timeSlice = $timeSlice ?? (int) floor(time() / 30);
    $key = base32_decode($secret);
    $binTime = pack('N*', 0) . pack('N*', $timeSlice); // 8-byte big-endian
    $hash = hash_hmac('sha1', $binTime, $key, true);
    $offset = ord($hash[strlen($hash) - 1]) & 0x0f;
    $part = (
        ((ord($hash[$offset]) & 0x7f) << 24) |
        ((ord($hash[$offset + 1]) & 0xff) << 16) |
        ((ord($hash[$offset + 2]) & 0xff) << 8) |
        (ord($hash[$offset + 3]) & 0xff)
    );
    return str_pad((string) ($part % 1000000), 6, '0', STR_PAD_LEFT);
}

/** Verify a user-entered code, allowing ±1 time window for clock drift. */
function totp_verify(string $secret, string $code): bool
{
    $code = preg_replace('/\D/', '', $code) ?? '';
    if (strlen($code) !== 6) return false;
    $now = (int) floor(time() / 30);
    for ($w = -1; $w <= 1; $w++) {
        if (hash_equals(totp_code($secret, $now + $w), $code)) {
            return true;
        }
    }
    return false;
}

/** Build the otpauth:// provisioning URI (for QR codes / authenticator apps). */
function totp_uri(string $secret, string $account, string $issuer = 'LABBOK'): string
{
    return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account)
        . '?secret=' . $secret
        . '&issuer=' . rawurlencode($issuer)
        . '&algorithm=SHA1&digits=6&period=30';
}
