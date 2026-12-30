<?php

declare(strict_types=1);

namespace Robase;

use Robase\Exception\RobaseException;
use Robase\Exception\SpamDetectedException;
use Robase\Exception\ValidationException;
use Robase\Model\Message;
use Robase\Model\SendSmsResult;
use Robase\Model\SmsBatch;
use Robase\Model\SmsBatchAccepted;

/** The /v1/sms endpoints. Access via `$client->sms`. */
final class Sms
{
    /** The longest message body the API accepts. */
    public const MAX_MESSAGE_LENGTH = 918;

    /** The most phone numbers in one batch. */
    public const MAX_BATCH_NUMBERS = 1000;

    public const TYPE_TRANSACTIONAL = 'transactional';

    /** An offer, a greeting or a newsletter. Robase sends it as a campaign. */
    public const TYPE_MARKETING = 'marketing';

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Queues a transactional SMS. Routing, billing and provider failover are the
     * same as for OTPs.
     *
     * Returns as soon as the message is queued and charged — the status is
     * always pending. Subscribe to the sms.delivered / sms.failed webhooks, or
     * poll {@see get()}, to learn the outcome.
     *
     * @param array<string, mixed>|null $metadata Arbitrary data stored with the message.
     * @param array<string, mixed>      $options  Per-call overrides; see {@see Client::request()}.
     * @param string|null               $senderId One of your approved sender IDs. Null uses the workspace default.
     * @param string|null               $type     TYPE_TRANSACTIONAL (default) or TYPE_MARKETING.
     * @param string|null               $campaign The campaign name of a marketing SMS.
     * @param bool|null                 $redirect False keeps marketing text out of a campaign.
     *
     * @throws SpamDetectedException When anti-spam blocks the message; its detail
     *                               holds the score, category and reason.
     * @throws RobaseException
     */
    public function send(
        string $phoneNumber,
        string $message,
        ?array $metadata = null,
        array $options = [],
        ?string $senderId = null,
        ?string $type = null,
        ?string $campaign = null,
        ?bool $redirect = null,
    ): SendSmsResult {
        if ($phoneNumber === '') {
            throw new ValidationException('validation_error', 'phone_number is required');
        }
        if ($message === '') {
            throw new ValidationException('validation_error', 'message is required');
        }
        if (strlen($message) > self::MAX_MESSAGE_LENGTH) {
            throw new ValidationException(
                'validation_error',
                sprintf('message must be at most %d characters', self::MAX_MESSAGE_LENGTH),
            );
        }

        $body = ['phone_number' => $phoneNumber, 'message' => $message]
            + self::extras($metadata, $type, $campaign, $redirect, $senderId);

        return SendSmsResult::fromArray($this->client->request('POST', '/v1/sms/send', $body, $options));
    }

    /**
     * Sends one message to many numbers. Each number becomes one SMS with its
     * own ID, price and webhooks. Read the result with {@see getBatch()}, or
     * subscribe to the sms.batch.completed webhook.
     *
     * @param list<string>              $phoneNumbers 1 to MAX_BATCH_NUMBERS numbers in E.164 format.
     * @param array<string, mixed>|null $metadata
     * @param array<string, mixed>      $options
     *
     * @throws RobaseException
     */
    public function sendBatch(
        array $phoneNumbers,
        string $message,
        ?array $metadata = null,
        array $options = [],
        ?string $type = null,
        ?string $campaign = null,
        ?bool $redirect = null,
    ): SmsBatchAccepted {
        $count = count($phoneNumbers);
        if ($count === 0 || $count > self::MAX_BATCH_NUMBERS) {
            throw new ValidationException(
                'validation_error',
                sprintf('phone_numbers needs 1 to %d numbers', self::MAX_BATCH_NUMBERS),
            );
        }
        if ($message === '') {
            throw new ValidationException('validation_error', 'message is required');
        }

        $body = ['phone_numbers' => array_values($phoneNumbers), 'message' => $message]
            + self::extras($metadata, $type, $campaign, $redirect);

        return SmsBatchAccepted::fromArray($this->client->request('POST', '/v1/sms/send', $body, $options));
    }

    /**
     * Retrieves the state of a batch and the result of each number.
     *
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function getBatch(string $batchId, array $options = []): SmsBatch
    {
        if ($batchId === '') {
            throw new ValidationException('validation_error', 'batchId is required');
        }

        $path = '/v1/sms/batches/' . rawurlencode($batchId);

        return SmsBatch::fromArray($this->client->request('GET', $path, null, $options));
    }

    /**
     * The optional send fields.
     *
     * @param array<string, mixed>|null $metadata
     *
     * @return array<string, mixed>
     */
    private static function extras(
        ?array $metadata,
        ?string $type,
        ?string $campaign,
        ?bool $redirect,
        ?string $senderId = null,
    ): array {
        $body = [];
        if ($metadata !== null) {
            $body['metadata'] = $metadata;
        }
        if ($senderId !== null && $senderId !== '') {
            $body['sender_id'] = $senderId;
        }
        if ($type !== null) {
            $body['type'] = $type;
        }
        if ($campaign !== null) {
            $body['campaign'] = $campaign;
        }
        if ($redirect !== null) {
            $body['redirect'] = $redirect;
        }

        return $body;
    }

    /**
     * Retrieves the current state of a transactional SMS.
     *
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function get(string $id, array $options = []): Message
    {
        if ($id === '') {
            throw new ValidationException('validation_error', 'id is required');
        }

        $path = '/v1/sms/' . rawurlencode($id);

        return Message::fromArray($this->client->request('GET', $path, null, $options));
    }
}
