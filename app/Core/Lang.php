<?php
declare(strict_types=1);

namespace App\Core;

/**
 * JSON-based UI translations. Add a new language by dropping
 * languages/{code}.json (same keys as ar.json) — no code changes needed.
 */
final class Lang
{
    private static ?array $dict = null;
    private static ?string $code = null;
    private const FALLBACK = 'ar';

    public static function set(string $code): void
    {
        self::$code = array_key_exists($code, self::available()) ? $code : self::FALLBACK;
        self::$dict = null;
    }

    public static function t(string $key, array $params = []): string
    {
        $dict = self::dict();
        $value = $dict;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                $value = null;
                break;
            }
            $value = $value[$part];
        }
        if (!is_string($value)) {
            return $key;
        }
        foreach ($params as $p => $v) {
            $value = str_replace('{' . $p . '}', (string) $v, $value);
        }
        return $value;
    }

    /** @return array<string,array{name:string,dir:string}> */
    public static function available(): array
    {
        static $list = null;
        if ($list !== null) {
            return $list;
        }
        $list = [];
        foreach (glob(self::path() . '/*.json') ?: [] as $file) {
            $data = json_decode((string) file_get_contents($file), true);
            $code = $data['_meta']['code'] ?? pathinfo($file, PATHINFO_FILENAME);
            $list[$code] = [
                'name' => $data['_meta']['name'] ?? $code,
                'dir' => $data['_meta']['dir'] ?? 'ltr',
            ];
        }
        return $list;
    }

    public static function dir(): string
    {
        return self::available()[self::$code ?? self::FALLBACK]['dir'] ?? 'ltr';
    }

    private static function dict(): array
    {
        if (self::$dict !== null) {
            return self::$dict;
        }
        $code = self::$code ?? self::FALLBACK;
        $file = self::path() . '/' . $code . '.json';
        if (!is_file($file)) {
            $file = self::path() . '/' . self::FALLBACK . '.json';
        }
        return self::$dict = json_decode((string) file_get_contents($file), true) ?: [];
    }

    private static function path(): string
    {
        return base_path('languages');
    }
}
