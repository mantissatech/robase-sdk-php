<?php

declare(strict_types=1);

namespace Robase\Model;

use DateTimeImmutable;
use Robase\MessageStatus;

/** The result of {@see \Robase\Sms::send()}. */
final class SendSmsResult
{
    public function __construct(
        public readonly string $id,
        public readonly string $phoneNumber,
        public readonly string $countryCode,
        public readonly int $creditCost,
        /** Pending, or scheduled for a marketing SMS outside sending hours. */
        public readonly MessageStatus $status,
        public readonly ?DateTimeImmutable $createdAt,
        /** The sender name on the first attempt. */
        public readonly ?string $senderId = null,
        /** "promotional" on a marketing SMS. */
        public readonly ?string $class = null,
        /** The campaign a marketing SMS joined. */
        public readonly ?string $campaignId = null,
        /** True when Robase sent marketing text as a campaign. */
        public readonly bool $redirected = false,
        /** Set with the status scheduled. */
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
            creditCost: Hydrate::int($data, 'credit_cost'),
            status: Hydrate::messageStatus($data, 'status'),
            createdAt: Hydrate::dateTime($data, 'created_at'),
            senderId: Hydrate::nullableString($data, 'sender_id'),
            class: Hydrate::nullableString($data, 'class'),
            campaignId: Hydrate::nullableString($data, 'campaign_id'),
            redirected: Hydrate::bool($data, 'redirected'),
            sendAt: Hydrate::dateTime($data, 'send_at'),
        );
    }
}
