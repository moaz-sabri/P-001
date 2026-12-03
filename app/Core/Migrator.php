<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Schema management, portable between MySQL and SQLite.
 *
 * - run() creates the base tables (idempotent), then applies MIGRATIONS in order.
 * - The applied version lives in settings key "_schema". Add a migration by appending to
 *   MIGRATIONS (never edit or reorder existing entries). See docs/EXTENDING.md.
 */
final class Migrator
{
    /**
     * Ordered, append-only. Each entry is a list of SQL statements (use {INT}/{TXT} for portable types).
     * Example: ['ALTER TABLE items ADD COLUMN sku VARCHAR(60) NULL']
     * @var list<list<string>>
     */
    private const MIGRATIONS = [
        // 1: product data for search engines (brand, SKU, availability, specs "name | value" per line)
        [
            'ALTER TABLE items ADD COLUMN brand VARCHAR(120) NULL',
            'ALTER TABLE items ADD COLUMN sku VARCHAR(60) NULL',
            "ALTER TABLE items ADD COLUMN availability VARCHAR(20) NOT NULL DEFAULT 'in_stock'",
            'ALTER TABLE items ADD COLUMN specs {TXT} NULL',
        ],
    ];

    public static function latest(): int
    {
        return count(self::MIGRATIONS);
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
        $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
        $txt = $sqlite ? 'TEXT' : 'LONGTEXT';
        $now = $sqlite ? "DEFAULT CURRENT_TIMESTAMP" : 'DEFAULT CURRENT_TIMESTAMP';
        $engine = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $int = $sqlite ? 'INTEGER' : 'INT';

        $tables = [
            "CREATE TABLE IF NOT EXISTS settings (k VARCHAR(100) NOT NULL PRIMARY KEY, v $txt NULL)$engine",
            "CREATE TABLE IF NOT EXISTS sections (id $id, type VARCHAR(40) NOT NULL, title VARCHAR(200) NOT NULL DEFAULT '',
                data $txt NULL, position $int NOT NULL DEFAULT 0, enabled $int NOT NULL DEFAULT 1)$engine",
            "CREATE TABLE IF NOT EXISTS categories (id $id, name VARCHAR(150) NOT NULL, position $int NOT NULL DEFAULT 0)$engine",
            "CREATE TABLE IF NOT EXISTS items (id $id, category_id $int NULL, title VARCHAR(200) NOT NULL,
                description $txt NULL, price DECIMAL(10,2) NULL, image VARCHAR(255) NULL, link VARCHAR(255) NULL,
                featured $int NOT NULL DEFAULT 0, active $int NOT NULL DEFAULT 1, position $int NOT NULL DEFAULT 0,
                created_at TIMESTAMP NULL $now)$engine",
            "CREATE TABLE IF NOT EXISTS inquiries (id $id, kind VARCHAR(20) NOT NULL DEFAULT 'message', item_id $int NULL,
                name VARCHAR(150) NOT NULL, phone VARCHAR(50) NULL, email VARCHAR(150) NULL, message $txt NULL,
                date_wanted VARCHAR(20) NULL, time_wanted VARCHAR(10) NULL, quantity $int NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'new', ip_hash VARCHAR(64) NULL,
                created_at TIMESTAMP NULL $now)$engine",
        ];
        foreach ($tables as $sql) {
            Database::pdo()->exec($sql);
        }
        $swap = ['{INT}' => $int, '{TXT}' => $txt];
        for ($v = self::current(); $v < self::latest(); $v++) {
            foreach (self::MIGRATIONS[$v] as $sql) {
                Database::pdo()->exec(strtr($sql, $swap));
            }
        }
        Database::run("DELETE FROM settings WHERE k = '_schema'");
        Database::run("INSERT INTO settings (k, v) VALUES ('_schema', ?)", [(string) self::latest()]);
    }
}
