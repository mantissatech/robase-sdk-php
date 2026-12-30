<?php

declare(strict_types=1);

namespace Robase\Model;

use DateTimeImmutable;

/**
 * One webhook event Robase sent. The bodies, the signature and the attempts
 * are set by {@see \Robase\Events::get()} only.
 */
final class EventDelivery
{
    /**
     * @param string                     $id          The X-Robase-Delivery-Id value.
     * @param string                     $type        The event type, for example "sms.delivered".
     * @param string                     $status      "pending", "delivered" or "failed".
     * @param int|null                   $statusCode  The last HTTP status of the endpoint.
     * @param string                     $requestBody The body Robase signed.
     * @param string                     $signature   The X-Robase-Signature value.
     * @param list<array<string, mixed>> $attempts    Each attempt, oldest first: attempt, trigger
     *                                                ("auto" or "retry"), status_code, error,
     *                                                duration_ms and created_at.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly string $status,
        public readonly ?int $statusCode,
        public readonly string $url,
        public readonly int $attemptCount,
        public readonly ?string $lastError,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $completedAt,
        public readonly string $requestBody,
        public readonly string $signature,
        public readonly string $responseBody,
        public readonly array $attempts,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $attempts = [];
        foreach (Hydrate::map($data, 'attempts') ?? [] as $attempt) {
            if (is_array($attempt)) {
                /** @var array<string, mixed> $attempt */
                $attempts[] = $attempt;
            }
        }

        return new self(
            id: Hydrate::string($data, 'id'),
            type: Hydrate::string($data, 'type'),
            status: Hydrate::string($data, 'status'),
            statusCode: Hydrate::nullableInt($data, 'status_code'),
            url: Hydrate::string($data, 'url'),
            attemptCount: Hydrate::int($data, 'attempt_count'),
            lastError: Hydrate::nullableString($data, 'last_error'),
            createdAt: Hydrate::dateTime($data, 'created_at'),
            completedAt: Hydrate::dateTime($data, 'completed_at'),
            requestBody: Hydrate::string($data, 'request_body'),
            signature: Hydrate::string($data, 'signature'),
            responseBody: Hydrate::string($data, 'response_body'),
            attempts: $attempts,
        );
    }
}
