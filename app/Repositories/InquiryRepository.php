<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database as DB;

final class InquiryRepository
{
    public function create(array $data): int
    {
        return DB::insert('inquiries', $data + ['created_at' => date('Y-m-d H:i:s')]);
    }

    public function list(string $status = '', string $kind = ''): array
    {
        $w = [];
        $p = [];
        if ($status !== '') {
            $w[] = 'q.status = ?';
            $p[] = $status;
        }
        if ($kind !== '') {
            $w[] = 'q.kind = ?';
            $p[] = $kind;
        }
        return DB::all('SELECT q.*, i.title AS item_title FROM inquiries q LEFT JOIN items i ON i.id = q.item_id'
            . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY q.id DESC LIMIT 300', $p);
    }

    public function setStatus(int $id, string $status): void
    {
        DB::update('inquiries', $id, ['status' => $status]);
    }

    public function delete(int $id): void
    {
        DB::run('DELETE FROM inquiries WHERE id = ?', [$id]);
    }

    public function countByStatus(): array
    {
        return array_column(DB::all('SELECT status, COUNT(*) AS c FROM inquiries GROUP BY status'), 'c', 'status');
    }

    public function recentFromIp(string $hash, int $minutes = 60): int
    {
        $since = date('Y-m-d H:i:s', time() - $minutes * 60);
        return (int) DB::one('SELECT COUNT(*) AS c FROM inquiries WHERE ip_hash = ? AND created_at >= ?', [$hash, $since])['c'];
    }
}
