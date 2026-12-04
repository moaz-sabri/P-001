<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database as DB;
use App\Models\Category;

final class CategoryRepository
{
    /** @return list<Category> */
    public function all(): array
    {
        return Category::collect(DB::all('SELECT c.*, (SELECT COUNT(*) FROM items i WHERE i.category_id = c.id AND i.active = 1) AS items_count FROM categories c ORDER BY position, id'));
    }

    public function create(string $name): void
    {
        DB::insert('categories', ['name' => $name, 'position' => (int) (DB::one('SELECT MAX(position) AS m FROM categories')['m'] ?? 0) + 1]);
    }

    public function rename(int $id, string $name): void
    {
        DB::update('categories', $id, ['name' => $name]);
    }

    public function delete(int $id): void
    {
        DB::run('UPDATE items SET category_id = NULL WHERE category_id = ?', [$id]);
        DB::run('DELETE FROM categories WHERE id = ?', [$id]);
    }
}
