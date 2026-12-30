<?php

declare(strict_types=1);

namespace Robase\Model;

/**
 * One page of a list endpoint.
 *
 * @template T
 */
final class Page
{
    /** @param list<T> $data */
    public function __construct(
        public readonly array $data,
        public readonly int $total,
        public readonly int $limit,
        public readonly int $offset,
    ) {
    }

    /**
     * @template I
     *
     * @param array<string, mixed>             $body
     * @param callable(array<string, mixed>): I $item Builds one item from a row.
     *
     * @return self<I>
     */
    public static function fromArray(array $body, callable $item): self
    {
        $rows = is_array($body['data'] ?? null) ? $body['data'] : [];
        $data = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $data[] = $item($row);
            }
        }

        return new self(
            $data,
            Hydrate::int($body, 'total'),
            Hydrate::int($body, 'limit'),
            Hydrate::int($body, 'offset'),
        );
    }
}
