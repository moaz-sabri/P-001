<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Schema management, portable between MySQL and SQLite.
 *
 * - run() applies database/migrations/0000_base_schema.sql unconditionally (idempotent,
 *   IF NOT EXISTS), then any numbered migration files not yet applied, in filename order.
 * - The applied version lives in settings key "_schema" as the count of numbered migrations
 *   applied. Add a migration by appending a new `NNNN_description.sql` file (never edit or
 *   reorder existing ones). See docs/EXTENDING.md.
 */
final class Migrator
{
    private const BASE_SCHEMA_FILE = '0000_base_schema.sql';

    public static function latest(): int
    {
        return count(self::versionedFiles());
    }

    private static function current(): int
    {
        return (int) (Database::one("SELECT v FROM settings WHERE k = '_schema'")['v'] ?? 0);
    }

    public static function needed(): bool
    {
        Database::pdo();   // a connection failure must surface, not look like "no schema"
        try {
            return self::current() < self::latest() || Database::one("SELECT 1 FROM settings WHERE k = '_schema'") === null;
        } catch (\PDOException) {
            return true;   // settings table missing
        }
    }

    public static function run(): void
    {
        $sqlite = Database::isSqlite();
        $swap = [
            '{ID}' => $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY',
            '{TXT}' => $sqlite ? 'TEXT' : 'LONGTEXT',
            '{NOW}' => 'DEFAULT CURRENT_TIMESTAMP',
            '{ENGINE}' => $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
            '{INT}' => $sqlite ? 'INTEGER' : 'INT',
        ];

        self::apply(self::migrationsPath() . '/' . self::BASE_SCHEMA_FILE, $swap);

        $files = self::versionedFiles();
        for ($v = self::current(); $v < count($files); $v++) {
            self::apply($files[$v], $swap);
        }

        Database::run("DELETE FROM settings WHERE k = '_schema'");
        Database::run("INSERT INTO settings (k, v) VALUES ('_schema', ?)", [(string) count($files)]);
    }

    private static function apply(string $file, array $swap): void
    {
        foreach (self::statements((string) file_get_contents($file)) as $sql) {
            Database::pdo()->exec(strtr($sql, $swap));
        }
    }

    /** @return list<string> */
    private static function statements(string $sql): array
    {
        $lines = [];
        foreach (explode("\n", $sql) as $line) {
            $line = rtrim($line);
            if ($line === '' || str_starts_with(ltrim($line), '--')) {
                continue;
            }
            $lines[] = $line;
        }
        return array_values(array_filter(array_map('trim', explode(';', implode("\n", $lines))), fn (string $s) => $s !== ''));
    }

    /** @return list<string> absolute paths, sorted, excluding the base schema file */
    private static function versionedFiles(): array
    {
        $files = glob(self::migrationsPath() . '/*.sql') ?: [];
        sort($files, SORT_STRING);
        return array_values(array_filter($files, fn (string $f) => basename($f) !== self::BASE_SCHEMA_FILE));
    }

    private static function migrationsPath(): string
    {
        return base_path('database/migrations');
    }
}
