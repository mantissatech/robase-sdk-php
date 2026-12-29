<?php

declare(strict_types=1);

namespace Robase;

use Robase\Exception\RobaseException;
use Robase\Exception\ValidationException;
use Robase\Model\ApiRequest;
use Robase\Model\Page;

/**
 * The /v1/requests endpoints: the API requests of the workspace.
 * Access via `$client->requests`.
 */
final class Requests
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Lists API requests, newest first. A request that passed stays for 7
     * days. A refused request stays for 30 days. The list has no bodies.
     *
     * @param array<string, mixed> $params  status ("2xx", "3xx", "4xx", "5xx", "error" or a
     *                                      status code), method, path, from, to (RFC 3339),
     *                                      limit, offset.
     * @param array<string, mixed> $options
     *
     * @return Page<ApiRequest>
     *
     * @throws RobaseException
     */
    public function list(array $params = [], array $options = []): Page
    {
        $body = $this->client->request('GET', '/v1/requests' . Client::query($params), null, $options);

        return Page::fromArray($body, ApiRequest::fromArray(...));
    }

    /**
     * Returns one request with its headers and bodies.
     *
     * @param string               $id      The Robase-Request-Id response header.
     * @param array<string, mixed> $options
     *
     * @throws RobaseException
     */
    public function get(string $id, array $options = []): ApiRequest
    {
        if ($id === '') {
            throw new ValidationException('validation_error', 'id is required');
        }

        return ApiRequest::fromArray(
            $this->client->request('GET', '/v1/requests/' . rawurlencode($id), null, $options),
        );
    }
}
