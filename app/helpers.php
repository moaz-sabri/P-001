<?php
declare(strict_types=1);

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(string $p = ''): string
{
    return dirname(__DIR__) . ($p !== '' ? '/' . ltrim($p, '/') : '');
}

function env(string $key, mixed $default = null): mixed
{
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

function url(string $path = ''): string
{
    $base = rtrim((string) env('APP_BASE_PATH', ''), '/');
    return $base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $f = base_path('public/' . ltrim($path, '/'));
    return url($path) . (is_file($f) ? '?v=' . filemtime($f) : '');
}

function money(mixed $v, string $currency = ''): string
{
    if ($v === null || $v === '') {
        return '';
    }
    $n = (float) $v;
    $s = floor($n) === $n ? number_format($n, 0) : number_format($n, 2);
    return trim($s . ' ' . $currency);
}
