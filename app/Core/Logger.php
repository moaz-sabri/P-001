<?php
declare(strict_types=1);

namespace App\Core;

final class Logger
{
    public static function error(string $msg): void
    {
        $dir = base_path('storage/logs');
        if (is_dir($dir) || @mkdir($dir, 0750, true)) {
            @file_put_contents($dir . '/app-' . date('Y-m-d') . '.log', '[' . date('c') . "] $msg\n", FILE_APPEND | LOCK_EX);
        }
    }
}
