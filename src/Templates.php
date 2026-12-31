<?php

declare(strict_types=1);

namespace Robase;

use Robase\Exception\RobaseException;

/** The /v1/templates endpoints. Access via `$client->templates`. */
final class Templates
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Stores a draft. Publish it before you send with it.
     *
     * @param array<string, mixed> $params  name, alias, subject, html, text, from, reply_to,
     *                                      variables (key, type, fallback_value).
     * @param array<string, mixed> $options
     *
     * @return string The template ID.
     *
     * @throws RobaseException
     */
    public function create(array $params, array $options = []): string
    {
        return Page::id($this->client->request('POST', '/v1/templates', $params, $options));
    }

    /**
     * Lists templates, newest first, with no content.
     *
     * @param array<string, mixed> $options
     *
     * @return array{data: list<array<string, mixed>>, has_more: bool}
     *
     * @throws RobaseException
     */
    public function list(?int $limit = null, ?string $after = null, array $options = []): array
    {
        return Page::read($this->client->request('GET', '/v1/templates' . Page::query($limit, $after), null, $options));
    }

    /**
     * Reads one template by its ID or alias.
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
     * Changes the draft. Sends use the published content.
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
     * Makes the draft the content that sends use.
     *
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function publish(string $id, array $options = []): void
    {
        $this->client->request('POST', self::path($id) . '/publish', null, $options);
    }

    /**
     * Copies a template into a new draft.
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
        return '/v1/templates/' . rawurlencode($id);
    }
}
