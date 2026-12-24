<?php

declare(strict_types=1);

namespace Robase\Model;

use DateTimeImmutable;

/** The result of {@see \Robase\Sms::sendBatch()}. */
final class SmsBatchAccepted
{
    public function __construct(
        /** Pass it to {@see \Robase\Sms::getBatch()}. */
        public readonly string $batchId,
        /** "processing" or "completed". */
        public readonly string $status,
        /** The numbers, with repeats removed. */
        public readonly int $total,
        public readonly ?DateTimeImmutable $createdAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            batchId: Hydrate::string($data, 'batch_id'),
            status: Hydrate::string($data, 'status'),
            total: Hydrate::int($data, 'total'),
            createdAt: Hydrate::dateTime($data, 'created_at'),
        );
    }
}
