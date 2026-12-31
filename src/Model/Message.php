<?php

declare(strict_types=1);

namespace Robase\Model;

use DateTimeImmutable;
use Robase\MessageStatus;

/** The full transactional SMS record from {@see \Robase\Sms::get()}. */
final class Message
{
    /** @param array<string, mixed>|null $metadata */
    public function __construct(
        public readonly string $id,
        public readonly string $phoneNumber,
        public readonly string $countryCode,
        public readonly string $message,
        public readonly int $creditCost,
        public readonly MessageStatus $status,
        public readonly ?array $metadata,
        public readonly ?DateTimeImmutable $createdAt,
        /** The sender name on the first attempt. */
        public readonly ?string $senderId = null,
        public readonly ?string $class = null,
        public readonly ?string $campaignId = null,
        public readonly bool $redirected = false,
        public readonly ?DateTimeImmutable $sendAt = null,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Hydrate::string($data, 'id'),
            phoneNumber: Hydrate::string($data, 'phone_number'),
            countryCode: Hydrate::string($data, 'country_code'),
            message: Hydrate::string($data, 'message'),
            creditCost: Hydrate::int($data, 'credit_cost'),
            status: Hydrate::messageStatus($data, 'status'),
            metadata: Hydrate::map($data, 'metadata'),
            createdAt: Hydrate::dateTime($data, 'created_at'),
            senderId: Hydrate::nullableString($data, 'sender_id'),
            class: Hydrate::nullableString($data, 'class'),
            campaignId: Hydrate::nullableString($data, 'campaign_id'),
            redirected: Hydrate::bool($data, 'redirected'),
            sendAt: Hydrate::dateTime($data, 'send_at'),
        );
    }
}
