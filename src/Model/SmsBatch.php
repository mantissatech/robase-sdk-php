<?php

declare(strict_types=1);

namespace Robase\Model;

use DateTimeImmutable;

/** The batch record from {@see \Robase\Sms::getBatch()}. */
final class SmsBatch
{
    /** @param list<SmsBatchResult> $results */
    public function __construct(
        public readonly string $batchId,
        /** "processing" or "completed". */
        public readonly string $status,
        public readonly int $total,
        public readonly int $accepted,
        public readonly int $failed,
        public readonly int $pending,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $completedAt,
        public readonly array $results,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $results = [];
        foreach (is_array($data['results'] ?? null) ? $data['results'] : [] as $row) {
            if (is_array($row)) {
                $results[] = SmsBatchResult::fromArray($row);
            }
        }

        return new self(
            batchId: Hydrate::string($data, 'batch_id'),
            status: Hydrate::string($data, 'status'),
            total: Hydrate::int($data, 'total'),
            accepted: Hydrate::int($data, 'accepted'),
            failed: Hydrate::int($data, 'failed'),
            pending: Hydrate::int($data, 'pending'),
            createdAt: Hydrate::dateTime($data, 'created_at'),
            completedAt: Hydrate::dateTime($data, 'completed_at'),
            results: $results,
        );
    }
}
