<?php

declare(strict_types=1);

namespace Robase;

use Robase\Exception\RobaseException;
use Robase\Model\Hydrate;
use Robase\Model\Page;
use Robase\Model\SandboxMessage;

/**
 * The /v1/sandbox endpoints. Access via `$client->sandbox`.
 * They need a test key ("robe_test_"). A live key gets sandbox_only.
 */
final class Sandbox
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Lists the messages the sandbox accepted, newest first, with the full
     * text. A test reads an OTP message here.
     *
     * @param array<string, mixed> $params  phone_number, limit, offset.
     * @param array<string, mixed> $options
     *
     * @return Page<SandboxMessage>
     *
     * @throws RobaseException
     */
    public function inbox(array $params = [], array $options = []): Page
    {
        $body = $this->client->request('GET', '/v1/sandbox/inbox' . Client::query($params), null, $options);

        return Page::fromArray($body, SandboxMessage::fromArray(...));
    }

    /**
     * Puts the test credits back to the start and empties the inbox.
     *
     * @param array<string, mixed> $options
     *
     * @return int The new balance.
     *
     * @throws RobaseException
     */
    public function reset(array $options = []): int
    {
        return Hydrate::int($this->client->request('POST', '/v1/sandbox/reset', null, $options), 'credits');
    }
}
