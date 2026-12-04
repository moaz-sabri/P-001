<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database as DB;
use App\Models\Inquiry;

final class InquiryRepository
{
    public function create(array $data): int
    {
        return DB::insert('inquiries', $data + ['created_at' => date('Y-m-d H:i:s')]);
    }

    /** @return list<Inquiry> */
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
        return Inquiry::collect(DB::all('SELECT q.*, i.title AS item_title FROM inquiries q LEFT JOIN items i ON i.id = q.item_id'
            . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY q.id DESC LIMIT 300', $p));
    }

    public function setStatus(int $id, string $status): void
    {
        DB::update('inquiries', $id, ['status' => $status]);
    }

    public function delete(int $id): void
    {
        DB::run('DELETE FROM inquiries WHERE id = ?', [$id]);
    }

    /** @return array<string,int> aggregate counts by status, not entities -- stays a plain map */
    public function countByStatus(): array
    {
        return array_column(DB::all('SELECT status, COUNT(*) AS c FROM inquiries GROUP BY status'), 'c', 'status');
    }

    /**
     * Inquiries per day for the last $days days (oldest first), for the dashboard chart.
     * @return list<array{label:string,n:int}> aggregate rows, not entities -- stays a plain list
     */
    public function daily(int $days = 14): array
    {
        $since = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
        $rows = array_column(DB::all('SELECT SUBSTR(created_at, 1, 10) AS d, COUNT(*) AS c FROM inquiries WHERE created_at >= ? GROUP BY d', [$since]), 'c', 'd');
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $t = strtotime("-$i days");
            $out[] = ['label' => date('m/d', $t), 'n' => (int) ($rows[date('Y-m-d', $t)] ?? 0)];
        }
        return $out;
    }

    public function recentFromIp(string $hash, int $minutes = 60): int
    {
        $since = date('Y-m-d H:i:s', time() - $minutes * 60);
        return (int) DB::one('SELECT COUNT(*) AS c FROM inquiries WHERE ip_hash = ? AND created_at >= ?', [$hash, $since])['c'];
    }
}
