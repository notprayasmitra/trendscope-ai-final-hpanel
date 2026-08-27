<?php
function app_crypto_key(): string {
    $c = require __DIR__.'/../config.php';
    $raw = (string)($c['app_key'] ?? '');
    if ($raw !== '') {
        $decoded = base64_decode($raw, true);
        if ($decoded !== false && strlen($decoded) >= 32) return substr($decoded, 0, 32);
        return hash('sha256', $raw, true);
    }
    // Backward-compatible fallback for older installs. New installs always get app_key.
    return hash('sha256', __DIR__.'|'.($c['app_name'] ?? 'TrendScope AI').'|'.($c['mysql']['database'] ?? ''), true);
}

function encrypt_secret(string $plain): string {
    if ($plain === '') return '';
    if (!function_exists('openssl_encrypt')) return $plain;
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', app_crypto_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) throw new Exception('Unable to encrypt credential.');
    return 'enc:v1:'.base64_encode($iv.$tag.$cipher);
}

function decrypt_secret(string $stored): string {
    if ($stored === '' || !str_starts_with($stored, 'enc:v1:')) return $stored; // legacy plaintext
    if (!function_exists('openssl_decrypt')) return '';
    $raw = base64_decode(substr($stored, 7), true);
    if ($raw === false || strlen($raw) < 29) return '';
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', app_crypto_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return $plain === false ? '' : $plain;
}

function secret_setting(string $key, string $default=''): string {
    $stored = setting($key, '');
    return $stored === '' ? $default : decrypt_secret($stored);
}

function set_secret_setting(string $key, string $value): void {
    set_setting($key, $value === '' ? '' : encrypt_secret($value));
}

function secret_configured(string $key): bool {
    return trim(secret_setting($key)) !== '';
}
