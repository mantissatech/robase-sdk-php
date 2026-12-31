<?php

declare(strict_types=1);

namespace Robase;

use Robase\Exception\RobaseException;

/** The /v1/segments endpoints. Access via `$client->segments`. */
final class Segments
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return string The segment ID.
     *
     * @throws RobaseException
     */
    public function create(string $name, array $options = []): string
    {
        return Page::id($this->client->request('POST', '/v1/segments', ['name' => $name], $options));
    }

    /**
     * Lists segments, newest first.
     *
     * @param array<string, mixed> $options
     *
     * @return array{data: list<array<string, mixed>>, has_more: bool}
     *
     * @throws RobaseException
     */
    public function list(?int $limit = null, ?string $after = null, array $options = []): array
    {
        return Page::read($this->client->request('GET', '/v1/segments' . Page::query($limit, $after), null, $options));
    }

    /**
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
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function rename(string $id, string $name, array $options = []): void
    {
        $this->client->request('PATCH', self::path($id), ['name' => $name], $options);
    }

    /**
     * Deletes a segment. Its contacts stay.
     *
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function delete(string $id, array $options = []): void
    {
        $this->client->request('DELETE', self::path($id), null, $options);
    }

    /**
     * Lists the contacts of a segment.
     *
     * @param array<string, mixed> $options
     *
     * @return array{data: list<array<string, mixed>>, has_more: bool}
     *
     * @throws RobaseException
     */
    public function contacts(string $id, ?int $limit = null, ?string $after = null, array $options = []): array
    {
        $path = self::path($id) . '/contacts' . Page::query($limit, $after);

        return Page::read($this->client->request('GET', $path, null, $options));
    }

    private static function path(string $id): string
    {
        return '/v1/segments/' . rawurlencode($id);
    }
}
