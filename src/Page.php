<?php

declare(strict_types=1);

namespace Robase;

/**
 * Helpers for the email lists.
 *
 * @internal
 */
final class Page
{
    /** The query of a list call. */
    public static function query(?int $limit, ?string $after): string
    {
        $query = http_build_query(array_filter(
            ['limit' => $limit, 'after' => $after],
            static fn ($value): bool => $value !== null && $value !== '',
        ));

        return $query === '' ? '' : '?' . $query;
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array{data: list<array<string, mixed>>, has_more: bool}
     */
    public static function read(array $body): array
    {
        $rows = [];
        foreach (is_array($body['data'] ?? null) ? $body['data'] : [] as $row) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $rows[] = $row;
            }
        }

        return ['data' => $rows, 'has_more' => ($body['has_more'] ?? false) === true];
    }

    /** @param array<string, mixed> $body */
    public static function id(array $body): string
    {
        return is_string($body['id'] ?? null) ? $body['id'] : '';
    }
}
