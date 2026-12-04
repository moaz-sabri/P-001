<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database as DB;
use App\Models\Item;

final class ItemRepository
{
    /** @return list<Item> */
    public function list(bool $onlyActive = true, ?int $categoryId = null, bool $featured = false, ?int $limit = null, string $q = ''): array
    {
        $w = [];
        $p = [];
        if ($onlyActive) {
            $w[] = 'i.active = 1';
        }
        if ($categoryId) {
            $w[] = 'i.category_id = ?';
            $p[] = $categoryId;
        }
        if ($featured) {
            $w[] = 'i.featured = 1';
        }
        if ($q !== '') {
            $w[] = '(i.title LIKE ? OR i.description LIKE ?)';
            array_push($p, "%$q%", "%$q%");
        }
        $sql = 'SELECT i.*, c.name AS category FROM items i LEFT JOIN categories c ON c.id = i.category_id'
            . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY i.position, i.id DESC'
            . ($limit ? ' LIMIT ' . (int) $limit : '');
        return Item::collect(DB::all($sql, $p));
    }

    public function find(int $id): ?Item
    {
        $row = DB::one('SELECT i.*, c.name AS category FROM items i LEFT JOIN categories c ON c.id = i.category_id WHERE i.id = ?', [$id]);
        return $row ? Item::fromArray($row) : null;
    }

    public function save(?int $id, array $data): int
    {
        if ($id) {
            DB::update('items', $id, $data);
            return $id;
        }
        return DB::insert('items', $data);
    }

    public function delete(int $id): void
    {
        DB::run('UPDATE inquiries SET item_id = NULL WHERE item_id = ?', [$id]);
        DB::run('DELETE FROM items WHERE id = ?', [$id]);
    }

    public function count(): int
    {
        return (int) DB::one('SELECT COUNT(*) AS c FROM items')['c'];
    }
}
