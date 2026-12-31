<?php

declare(strict_types=1);

namespace Robase\Model;

use DateTimeImmutable;

/** An email from {@see \Robase\Emails::get()} or {@see \Robase\Emails::list()}. */
final class Email
{
    /**
     * @param list<string>          $to
     * @param list<string>          $cc
     * @param list<string>          $bcc
     * @param list<string>          $replyTo
     * @param string                $lastEvent scheduled, queued, sent, delivered, delivery_delayed,
     *                                         bounced, complained, failed, suppressed or canceled.
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly string $id,
        public readonly string $from,
        public readonly array $to,
        public readonly array $cc,
        public readonly array $bcc,
        public readonly array $replyTo,
        public readonly string $subject,
        public readonly ?string $html,
        public readonly ?string $text,
        public readonly string $lastEvent,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly array $headers = [],
        public readonly ?DateTimeImmutable $scheduledAt = null,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $headers = [];
        foreach (Hydrate::map($data, 'headers') ?? [] as $name => $value) {
            if (is_string($value)) {
                $headers[(string) $name] = $value;
            }
        }

        return new self(
            id: Hydrate::string($data, 'id'),
            from: Hydrate::string($data, 'from'),
            to: self::strings($data, 'to'),
            cc: self::strings($data, 'cc'),
            bcc: self::strings($data, 'bcc'),
            replyTo: self::strings($data, 'reply_to'),
            subject: Hydrate::string($data, 'subject'),
            html: Hydrate::nullableString($data, 'html'),
            text: Hydrate::nullableString($data, 'text'),
            lastEvent: Hydrate::string($data, 'last_event'),
            createdAt: Hydrate::dateTime($data, 'created_at'),
            headers: $headers,
            scheduledAt: Hydrate::dateTime($data, 'scheduled_at'),
        );
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<string>
     */
    private static function strings(array $data, string $key): array
    {
        $out = [];
        foreach (is_array($data[$key] ?? null) ? $data[$key] : [] as $value) {
            if (is_string($value)) {
                $out[] = $value;
            }
        }

        return $out;
    }
}
