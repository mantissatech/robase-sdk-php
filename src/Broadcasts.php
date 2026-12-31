<?php

declare(strict_types=1);

namespace Robase;

use Robase\Exception\RobaseException;

/** The /v1/broadcasts endpoints. Access via `$client->broadcasts`. */
final class Broadcasts
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Stores a draft. With `send => true` it also starts the send.
     *
     * @param array<string, mixed> $params  name, segment_id, from, subject, reply_to, preview_text,
     *                                      html, text. Optional: send, scheduled_at (ISO 8601).
     * @param array<string, mixed> $options
     *
     * @return string The broadcast ID.
     *
     * @throws RobaseException
     */
    public function create(array $params, array $options = []): string
    {
        return Page::id($this->client->request('POST', '/v1/broadcasts', $params, $options));
    }

    /**
     * Lists broadcasts, newest first, with no content.
     *
     * @param array<string, mixed> $options
     *
     * @return array{data: list<array<string, mixed>>, has_more: bool}
     *
     * @throws RobaseException
     */
    public function list(?int $limit = null, ?string $after = null, array $options = []): array
    {
        return Page::read($this->client->request('GET', '/v1/broadcasts' . Page::query($limit, $after), null, $options));
    }

    /**
     * Reads one broadcast with its status and counts.
     *
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     *
     * @throws RobaseException
     */
    public function get(string $id, array $options = []): array
    {
        return $this->client->request('GET', self::path($id), null, $options);
    }

    /**
     * Changes a draft.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function update(string $id, array $params, array $options = []): void
    {
        $this->client->request('PATCH', self::path($id), $params, $options);
    }

    /**
     * Sends a draft or a failed broadcast. Null sends now.
     *
     * @param \DateTimeInterface|null $at      30 days ahead at most.
     * @param array<string, mixed>    $options
     *
     * @throws RobaseException
     */
    public function send(string $id, ?\DateTimeInterface $at = null, array $options = []): void
    {
        $body = $at === null ? null : ['scheduled_at' => $at->format(\DateTimeInterface::ATOM)];
        $this->client->request('POST', self::path($id) . '/send', $body, $options);
    }

    /**
     * Sends the content to 1 to 3 addresses as normal emails.
     *
     * @param list<string>         $to
     * @param array<string, mixed> $options
     *
     * @return list<string> The IDs of the test emails.
     *
     * @throws RobaseException
     */
    public function test(string $id, array $to, array $options = []): array
    {
        $rows = Page::read($this->client->request('POST', self::path($id) . '/test', ['to' => $to], $options))['data'];

        return array_values(array_map(static fn (array $row): string => Page::id($row), $rows));
    }

    /**
     * Stops a broadcast that waits or is in a send.
     *
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function cancel(string $id, array $options = []): void
    {
        $this->client->request('POST', self::path($id) . '/cancel', null, $options);
    }

    /**
     * Copies a broadcast into a new draft.
     *
     * @param array<string, mixed> $options
     *
     * @return string The ID of the copy.
     *
     * @throws RobaseException
     */
    public function duplicate(string $id, array $options = []): string
    {
        return Page::id($this->client->request('POST', self::path($id) . '/duplicate', null, $options));
    }

    /**
     * Deletes a broadcast that is not in a send.
     *
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function delete(string $id, array $options = []): void
    {
        $this->client->request('DELETE', self::path($id), null, $options);
    }

    private static function path(string $id): string
    {
        return '/v1/broadcasts/' . rawurlencode($id);
    }
}
