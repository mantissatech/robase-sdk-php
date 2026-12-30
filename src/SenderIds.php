<?php

declare(strict_types=1);

namespace Robase;

use Robase\Exception\RobaseException;
use Robase\Model\SenderId;

/** The /v1/sender-ids endpoint. Access via `$client->senderIds`. */
final class SenderIds
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Lists the approved sender IDs. Pass one as `senderId` to
     * {@see Sms::send()} or {@see Otp::send()}.
     *
     * @param array<string, mixed> $options
     *
     * @return list<SenderId>
     *
     * @throws RobaseException
     */
    public function list(array $options = []): array
    {
        $body = $this->client->request('GET', '/v1/sender-ids', null, $options);
        $rows = [];
        foreach ($body['data'] ?? [] as $row) {
            if (is_array($row)) {
                $rows[] = SenderId::fromArray($row);
            }
        }

        return $rows;
    }
}
