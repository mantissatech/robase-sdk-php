<?php

declare(strict_types=1);

namespace Robase\Model;

use DateTimeImmutable;

/** A message the sandbox accepted. */
final class SandboxMessage
{
    /**
     * @param string      $kind      "otp", "sms" or "whatsapp".
     * @param string      $body      The full text, with the OTP code.
     * @param string      $outcome   The simulated result, for example "delivered".
     * @param string|null $messageId The OTP or SMS id that get() takes.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $kind,
        public readonly string $phoneNumber,
        public readonly string $body,
        public readonly string $outcome,
        public readonly ?string $messageId,
        public readonly ?string $sender,
        public readonly ?DateTimeImmutable $createdAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Hydrate::string($data, 'id'),
            kind: Hydrate::string($data, 'kind'),
            phoneNumber: Hydrate::string($data, 'phone_number'),
            body: Hydrate::string($data, 'body'),
            outcome: Hydrate::string($data, 'outcome'),
            messageId: Hydrate::nullableString($data, 'message_id'),
            sender: Hydrate::nullableString($data, 'sender'),
            createdAt: Hydrate::dateTime($data, 'created_at'),
        );
    }
}
