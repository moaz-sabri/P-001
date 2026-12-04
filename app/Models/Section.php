<?php
declare(strict_types=1);

namespace App\Models;

/**
 * A landing-page section row (table `sections`). The `data` column is stored as a JSON
 * string in the database; fromArray() decodes it to an array so consumers (SectionService,
 * Twig templates) can use `sec.data.field` / `$sec['data']['field']` directly.
 */
final class Section extends Model
{
    public static function fromArray(array $row): static
    {
        if (is_string($row['data'] ?? null)) {
            $row['data'] = json_decode($row['data'], true) ?: [];
        }
        return parent::fromArray($row);
    }
}
