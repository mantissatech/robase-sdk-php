<?php

declare(strict_types=1);

namespace Robase\Model;

use DateTimeImmutable;

/** A sending domain from {@see \Robase\Domains}. */
final class Domain
{
    /**
     * @param string                     $status  not_started, pending, verified, failed or temporary_failure.
     * @param list<array<string, mixed>> $records The DNS records to add: record, name, type, value, ttl,
     *                                            priority and status. Set on create, get and verify.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $status,
        public readonly string $region,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly array $records = [],
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $records = [];
        foreach (is_array($data['records'] ?? null) ? $data['records'] : [] as $record) {
            if (is_array($record)) {
                /** @var array<string, mixed> $record */
                $records[] = $record;
            }
        }

        return new self(
            id: Hydrate::string($data, 'id'),
            name: Hydrate::string($data, 'name'),
            status: Hydrate::string($data, 'status'),
            region: Hydrate::string($data, 'region'),
            createdAt: Hydrate::dateTime($data, 'created_at'),
            records: $records,
        );
    }
}
