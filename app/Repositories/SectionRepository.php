<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database as DB;
use App\Models\Section;

final class SectionRepository
{
    /** @return list<Section> */
    public function all(bool $onlyEnabled = false): array
    {
        $where = $onlyEnabled ? 'WHERE enabled = 1' : '';
        return Section::collect(DB::all("SELECT * FROM sections $where ORDER BY position, id"));
    }

    public function find(int $id): ?Section
    {
        $row = DB::one('SELECT * FROM sections WHERE id = ?', [$id]);
        return $row ? Section::fromArray($row) : null;
    }

    public function create(string $type, string $title, array $data): int
    {
        $pos = (int) (DB::one('SELECT MAX(position) AS m FROM sections')['m'] ?? 0) + 1;
        return DB::insert('sections', ['type' => $type, 'title' => $title, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'position' => $pos, 'enabled' => 1]);
    }

    public function update(int $id, array $fields): void
    {
        DB::update('sections', $id, $fields);
    }

    public function delete(int $id): void
    {
        DB::run('DELETE FROM sections WHERE id = ?', [$id]);
    }

    /** Swap position with the neighbour above (-1) or below (+1). */
    public function move(int $id, int $dir): void
    {
        $rows = $this->all();
        foreach ($rows as $i => $r) {
            if ((int) $r['id'] === $id && isset($rows[$i + $dir])) {
                $o = $rows[$i + $dir];
                // positions can tie, so renumber the whole list
                $order = array_column($rows, 'id');
                [$order[$i], $order[$i + $dir]] = [$order[$i + $dir], $order[$i]];
                foreach ($order as $p => $sid) {
                    DB::update('sections', (int) $sid, ['position' => $p + 1]);
                }
                return;
            }
        }
    }
}
