<?php

declare(strict_types=1);

namespace Robase;

use Robase\Exception\RobaseException;
use Robase\Model\Domain;

/** The /v1/domains endpoints. Access via `$client->domains`. */
final class Domains
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Adds a domain. The answer has the DNS records to add.
     *
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function create(string $name, array $options = []): Domain
    {
        return Domain::fromArray($this->client->request('POST', '/v1/domains', ['name' => $name], $options));
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return list<Domain>
     *
     * @throws RobaseException
     */
    public function list(array $options = []): array
    {
        $body = $this->client->request('GET', '/v1/domains', null, $options);
        $rows = [];
        foreach (is_array($body['data'] ?? null) ? $body['data'] : [] as $row) {
            if (is_array($row)) {
                $rows[] = Domain::fromArray($row);
            }
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function get(string $id, array $options = []): Domain
    {
        return Domain::fromArray($this->client->request('GET', self::path($id), null, $options));
    }

    /**
     * Checks the DNS records now.
     *
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function verify(string $id, array $options = []): Domain
    {
        return Domain::fromArray($this->client->request('POST', self::path($id) . '/verify', null, $options));
    }

    /**
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function remove(string $id, array $options = []): void
    {
        $this->client->request('DELETE', self::path($id), null, $options);
    }

    private static function path(string $id): string
    {
        return '/v1/domains/' . rawurlencode($id);
    }
}
