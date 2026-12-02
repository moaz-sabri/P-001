<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database as DB;

final class SettingsRepository
{
    /** @return array<string,string> */
    public function all(): array
    {
        return array_column(DB::all('SELECT k, v FROM settings'), 'v', 'k');
    }

    public function set(string $key, string $value): void
    {
        DB::run('DELETE FROM settings WHERE k = ?', [$key]);
        DB::run('INSERT INTO settings (k, v) VALUES (?, ?)', [$key, $value]);
    }
}
