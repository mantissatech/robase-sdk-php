<?php

declare(strict_types=1);

namespace Robase;

use Robase\Exception\RobaseException;
use Robase\Exception\ValidationException;
use Robase\Model\Email;

/** The /v1/emails endpoints. Access via `$client->emails`. */
final class Emails
{
    public const MAX_BATCH = 100;

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Sends one email.
     *
     * @param array<string, mixed> $params  from, to, subject, and html or text. Optional: cc, bcc,
     *                                      reply_to, headers, tags, attachments (filename and
     *                                      base64 content), scheduled_at (ISO 8601). Or to and
     *                                      template (id and variables) in place of the content.
     * @param array<string, mixed> $options Per-call overrides; see {@see Client::request()}.
     *
     * @return string The email ID.
     *
     * @throws RobaseException
     */
    public function send(array $params, array $options = []): string
    {
        self::check($params);
        $body = $this->client->request('POST', '/v1/emails', $params, $options);

        return is_string($body['id'] ?? null) ? $body['id'] : '';
    }

    /**
     * Sends 1 to 100 emails. The IDs come back in the same order.
     *
     * @param list<array<string, mixed>> $emails
     * @param array<string, mixed>       $options
     *
     * @return list<string>
     *
     * @throws RobaseException
     */
    public function sendBatch(array $emails, array $options = []): array
    {
        $emails = array_values($emails);
        if ($emails === [] || count($emails) > self::MAX_BATCH) {
            throw new ValidationException('validation_error', 'a batch has 1 to 100 emails');
        }
        foreach ($emails as $email) {
            self::check($email);
        }
        $body = $this->client->request('POST', '/v1/emails/batch', $emails, $options);
        $ids = [];
        foreach (is_array($body['data'] ?? null) ? $body['data'] : [] as $row) {
            if (is_array($row) && is_string($row['id'] ?? null)) {
                $ids[] = $row['id'];
            }
        }

        return $ids;
    }

    /**
     * Reads one email and its last event.
     *
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function get(string $id, array $options = []): Email
    {
        return Email::fromArray(
            $this->client->request('GET', '/v1/emails/' . rawurlencode($id), null, $options),
        );
    }

    /**
     * Moves a scheduled email to a new time.
     *
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function reschedule(string $id, \DateTimeInterface $at, array $options = []): void
    {
        $body = ['scheduled_at' => $at->format(\DateTimeInterface::ATOM)];
        $this->client->request('PATCH', '/v1/emails/' . rawurlencode($id), $body, $options);
    }

    /**
     * Stops a scheduled email. The credits are refunded.
     *
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function cancel(string $id, array $options = []): void
    {
        $this->client->request('POST', '/v1/emails/' . rawurlencode($id) . '/cancel', null, $options);
    }

    /**
     * Lists emails, newest first.
     *
     * @param int|null             $limit 1 to 100. Null uses the default of 20.
     * @param string|null          $after The ID of the last email on the page before.
     * @param array<string, mixed> $options
     *
     * @return array{data: list<Email>, has_more: bool}
     *
     * @throws RobaseException
     */
    public function list(?int $limit = null, ?string $after = null, array $options = []): array
    {
        $query = http_build_query(array_filter(
            ['limit' => $limit, 'after' => $after],
            static fn ($value): bool => $value !== null && $value !== '',
        ));
        $body = $this->client->request('GET', '/v1/emails' . ($query === '' ? '' : '?' . $query), null, $options);
        $rows = [];
        foreach (is_array($body['data'] ?? null) ? $body['data'] : [] as $row) {
            if (is_array($row)) {
                $rows[] = Email::fromArray($row);
            }
        }

        return ['data' => $rows, 'has_more' => ($body['has_more'] ?? false) === true];
    }

    /** @param array<string, mixed> $params */
    private static function check(array $params): void
    {
        // A template gives the sender and the subject.
        $needed = isset($params['template']) ? ['to'] : ['from', 'to', 'subject'];
        foreach ($needed as $field) {
            if (($params[$field] ?? '') === '' || ($params[$field] ?? []) === []) {
                throw new ValidationException('validation_error', $field . ' is required');
            }
        }
    }
}
