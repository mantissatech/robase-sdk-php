<?php

declare(strict_types=1);

namespace Robase;

use Robase\Exception\RobaseException;
use Robase\Exception\ValidationException;
use Robase\Model\EventDelivery;
use Robase\Model\Page;

/**
 * The /v1/events endpoints: the webhook events Robase sent.
 * Access via `$client->events`.
 */
final class Events
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Lists webhook events, newest first.
     *
     * @param array<string, mixed> $params  status ("pending", "delivered", "failed"), type
     *                                      (for example "sms.delivered"), from, to (RFC 3339),
     *                                      limit, offset.
     * @param array<string, mixed> $options
     *
     * @return Page<EventDelivery>
     *
     * @throws RobaseException
     */
    public function list(array $params = [], array $options = []): Page
    {
        $body = $this->client->request('GET', '/v1/events' . Client::query($params), null, $options);

        return Page::fromArray($body, EventDelivery::fromArray(...));
    }

    /**
     * Returns one event with the signed body and each attempt.
     *
     * @param string               $id      The X-Robase-Delivery-Id header of the webhook.
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function get(string $id, array $options = []): EventDelivery
    {
        return EventDelivery::fromArray(
            $this->client->request('GET', '/v1/events/' . self::id($id), null, $options),
        );
    }

    /**
     * Sends the stored payload again, to the endpoint URL saved now. The
     * webhook has the same delivery ID and X-Robase-Replay: true. It needs a
     * full API key.
     *
     * @param array<string, mixed> $options
     *
     * @return EventDelivery The event, with status "pending".
     *
     * @throws RobaseException
     */
    public function replay(string $id, array $options = []): EventDelivery
    {
        return EventDelivery::fromArray(
            $this->client->request('POST', '/v1/events/' . self::id($id) . '/replay', null, $options),
        );
    }

    private static function id(string $id): string
    {
        if ($id === '') {
            throw new ValidationException('validation_error', 'id is required');
        }

        return rawurlencode($id);
    }
}
