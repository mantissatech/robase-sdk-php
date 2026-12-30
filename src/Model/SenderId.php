<?php

declare(strict_types=1);

namespace Robase\Model;

/** An approved sender ID from {@see \Robase\SenderIds::list()}. */
final class SenderId
{
    /**
     * @param string                $countryCode ISO 3166-1 alpha-2 code the name is approved for.
     * @param string                $traffic     transactional, marketing or both.
     * @param bool                  $default     True for the name used when a request has no sender ID.
     * @param array<string, string> $networks    Nigeria only: network to approved, pending or rejected.
     */
    public function __construct(
        public readonly string $senderId,
        public readonly string $countryCode,
        public readonly string $traffic,
        public readonly bool $default,
        public readonly array $networks = [],
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $networks = [];
        foreach (Hydrate::map($data, 'networks') ?? [] as $network => $status) {
            if (is_string($status)) {
                $networks[(string) $network] = $status;
            }
        }

        return new self(
            senderId: Hydrate::string($data, 'sender_id'),
            countryCode: Hydrate::string($data, 'country_code'),
            traffic: Hydrate::string($data, 'traffic'),
            default: Hydrate::bool($data, 'default'),
            networks: $networks,
        );
    }
}
