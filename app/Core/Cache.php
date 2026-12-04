<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Cache with namespace versioning: flush() bumps the version, so every key is invalidated at once.
 * Uses Redis when REDIS_HOST is set (phpredis), otherwise a file cache in storage/cache.
 */
final class Cache
{
    private static ?\Redis $redis = null;
    private static bool $tried = false;
    private static ?string $ver = null;
    private const ALLOWED_CLASSES = [
        \App\Models\Section::class,
        \App\Models\Item::class,
        \App\Models\Category::class,
        \App\Models\Inquiry::class,
    ];

    public static function redis(): ?\Redis
    {
        if (self::$tried) {
            return self::$redis;
        }
        self::$tried = true;
        $host = (string) env('REDIS_HOST', '');
        if ($host === '' || !class_exists(\Redis::class)) {
            return null;
        }
        try {
            $r = new \Redis();
            $r->connect($host, (int) env('REDIS_PORT', 6379), 1.5);
            if ($pw = (string) env('REDIS_PASSWORD', '')) {
                $r->auth($pw);
            }
            $r->setOption(\Redis::OPT_PREFIX, (string) env('REDIS_PREFIX', 'site:'));
            self::$redis = $r;
        } catch (\Throwable $e) {
            Logger::error('Redis unavailable, using file cache: ' . $e->getMessage());
        }
        return self::$redis;
    }

    public static function remember(string $key, int $ttl, callable $fn): mixed
    {
        $k = 'c:' . self::version() . ':' . $key;
        $hit = self::get($k);
        if ($hit !== null) {
            return $hit['v'];
        }
        $value = $fn();
        self::put($k, ['v' => $value], $ttl);
        return $value;
    }

    public static function flush(): void
    {
        self::$ver = null;
        $v = (string) time() . bin2hex(random_bytes(2));
        if ($r = self::redis()) {
            $r->set('ver', $v);
        } else {
            @file_put_contents(self::dir() . '/ver', $v);
        }
        self::$ver = $v;
    }

    /** Fixed-window counter (Redis only). Returns the new count, or null when Redis is off. */
    public static function hit(string $key, int $windowSeconds): ?int
    {
        $r = self::redis();
        if (!$r) {
            return null;
        }
        $n = (int) $r->incr('hit:' . $key);
        if ($n === 1) {
            $r->expire('hit:' . $key, $windowSeconds);
        }
        return $n;
    }

    public static function count(string $key): int
    {
        return (int) (self::redis()?->get('hit:' . $key) ?: 0);
    }

    private static function version(): string
    {
        if (self::$ver !== null) {
            return self::$ver;
        }
        $v = self::redis() ? self::redis()->get('ver') : @file_get_contents(self::dir() . '/ver');
        return self::$ver = ($v ?: '0');
    }

    private static function get(string $k): ?array
    {
        if ($r = self::redis()) {
            $raw = $r->get($k);
            if ($raw === false) {
                return null;
            }
            $data = unserialize($raw, ['allowed_classes' => self::ALLOWED_CLASSES]);
            return is_array($data) ? $data : null;
        }
        $f = self::dir() . '/' . md5($k);
        if (is_file($f)) {
            [$exp, $raw] = explode("\n", (string) file_get_contents($f), 2) + [1 => ''];
            if ((int) $exp > time()) {
                $data = unserialize($raw, ['allowed_classes' => self::ALLOWED_CLASSES]);
                return is_array($data) ? $data : null;
            }
            @unlink($f);
        }
        return null;
    }

    private static function put(string $k, array $v, int $ttl): void
    {
        if ($r = self::redis()) {
            $r->setEx($k, $ttl, serialize($v));
            return;
        }
        @file_put_contents(self::dir() . '/' . md5($k), (time() + $ttl) . "\n" . serialize($v), LOCK_EX);
    }

    private static function dir(): string
    {
        $d = base_path('storage/cache');
        if (!is_dir($d)) {
            @mkdir($d, 0750, true);
        }
        return $d;
    }
}
