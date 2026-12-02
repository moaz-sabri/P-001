<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if ((string) env('REDIS_HOST', '') !== '' && extension_loaded('redis')) {
            ini_set('session.save_handler', 'redis');
            ini_set('session.save_path', sprintf('tcp://%s:%s?prefix=%s', env('REDIS_HOST'), env('REDIS_PORT', 6379), rawurlencode((string) env('REDIS_PREFIX', 'site:')) . 'sess:'
                . ((string) env('REDIS_PASSWORD', '') !== '' ? '&auth=' . rawurlencode((string) env('REDIS_PASSWORD')) : '')));
        }
        session_name('site_sid');
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        ]);
        session_start();
    }

    public static function flash(?string $msg = null, string $type = 'success'): ?array
    {
        if ($msg !== null) {
            $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
            return null;
        }
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }

    public static function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    }

    public static function csrfValid(Request $r): bool
    {
        return hash_equals($_SESSION['csrf'] ?? '', (string) $r->input('_csrf', ''));
    }
}
