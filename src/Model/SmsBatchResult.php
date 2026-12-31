<?php

declare(strict_types=1);

namespace Robase\Model;

/** The result for one number of a batch. */
final class SmsBatchResult
{
    public function __construct(
        public readonly string $phoneNumber,
        /** "pending", "accepted" or "failed". */
        public readonly string $status,
        /** The SMS of an accepted number. */
        public readonly ?string $id,
        /** Why a number failed. */
        public readonly ?string $errorType,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            phoneNumber: Hydrate::string($data, 'phone_number'),
            status: Hydrate::string($data, 'status'),
            id: Hydrate::nullableString($data, 'id'),
            errorType: Hydrate::nullableString($data, 'error_type'),
        );
    }
}
