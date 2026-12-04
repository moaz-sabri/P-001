<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Base DTO for a database row. Thin wrapper, not an ORM: repositories build these from
 * DB::all()/DB::one() rows; writes still go through the repository with plain arrays.
 *
 * Implements ArrayAccess so existing `$item['title']` call sites (controllers, services,
 * Twig templates) keep working unchanged; new code can use `$item->title` instead.
 */
abstract class Model implements \ArrayAccess, \IteratorAggregate, \Countable
{
    /** @var array<string,mixed> */
    protected array $attributes;

    /** @param array<string,mixed> $attributes */
    final public function __construct(array $attributes)
    {
        $this->attributes = $attributes;
    }

    /** @param array<string,mixed> $row */
    public static function fromArray(array $row): static
    {
        return new static($row);
    }

    /**
     * @param list<array<string,mixed>> $rows
     * @return list<static>
     */
    public static function collect(array $rows): array
    {
        return array_map(static fn (array $row): static => static::fromArray($row), $rows);
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return $this->attributes;
    }

    public function __get(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }

    public function __isset(string $name): bool
    {
        return isset($this->attributes[$name]);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->attributes[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->attributes[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === null) {
            $this->attributes[] = $value;
        } else {
            $this->attributes[$offset] = $value;
        }
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->attributes[$offset]);
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->attributes);
    }

    public function count(): int
    {
        return count($this->attributes);
    }
}
