<?php

declare(strict_types=1);

namespace Robase;

use Robase\Exception\RobaseException;

/** The /v1/contacts endpoints. Access via `$client->contacts`. */
final class Contacts
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Adds a contact. A second create with the same email is refused.
     *
     * @param array<string, mixed> $params  email. Optional: first_name, last_name, unsubscribed,
     *                                      properties, segments (a list of ['id' => ...]).
     * @param array<string, mixed> $options
     *
     * @return string The contact ID.
     *
     * @throws RobaseException
     */
    public function create(array $params, array $options = []): string
    {
        return Page::id($this->client->request('POST', '/v1/contacts', $params, $options));
    }

    /**
     * Adds 1 to 1,000 contacts. A known email is not changed.
     *
     * @param list<array<string, mixed>> $contacts
     * @param array<string, mixed>       $options
     *
     * @return array<string, mixed> The keys created, existing and invalid.
     *
     * @throws RobaseException
     */
    public function import(array $contacts, ?string $segmentId = null, array $options = []): array
    {
        $body = ['contacts' => $contacts];
        if ($segmentId !== null && $segmentId !== '') {
            $body['segment_id'] = $segmentId;
        }

        return $this->client->request('POST', '/v1/contacts/import', $body, $options);
    }

    /**
     * Lists contacts, newest first.
     *
     * @param array<string, mixed> $options
     *
     * @return array{data: list<array<string, mixed>>, has_more: bool}
     *
     * @throws RobaseException
     */
    public function list(?int $limit = null, ?string $after = null, array $options = []): array
    {
        return Page::read($this->client->request('GET', '/v1/contacts' . Page::query($limit, $after), null, $options));
    }

    /**
     * Reads one contact by its ID or email.
     *
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     *
     * @throws RobaseException
     */
    public function get(string $idOrEmail, array $options = []): array
    {
        return $this->client->request('GET', self::path($idOrEmail), null, $options);
    }

    /**
     * Changes the given fields. A null property removes its key.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function update(string $idOrEmail, array $params, array $options = []): void
    {
        $this->client->request('PATCH', self::path($idOrEmail), $params, $options);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function delete(string $idOrEmail, array $options = []): void
    {
        $this->client->request('DELETE', self::path($idOrEmail), null, $options);
    }

    /**
     * Lists the segments of a contact.
     *
     * @param array<string, mixed> $options
     *
     * @return array{data: list<array<string, mixed>>, has_more: bool}
     *
     * @throws RobaseException
     */
    public function segments(string $idOrEmail, ?int $limit = null, ?string $after = null, array $options = []): array
    {
        $path = self::path($idOrEmail) . '/segments' . Page::query($limit, $after);

        return Page::read($this->client->request('GET', $path, null, $options));
    }

    /**
     * Puts a contact in a segment.
     *
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function addToSegment(string $idOrEmail, string $segmentId, array $options = []): void
    {
        $this->client->request('POST', self::path($idOrEmail) . '/segments/' . rawurlencode($segmentId), null, $options);
    }

    /**
     * Takes a contact out of a segment.
     *
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function removeFromSegment(string $idOrEmail, string $segmentId, array $options = []): void
    {
        $this->client->request('DELETE', self::path($idOrEmail) . '/segments/' . rawurlencode($segmentId), null, $options);
    }

    private static function path(string $id): string
    {
        return '/v1/contacts/' . rawurlencode($id);
    }
}
