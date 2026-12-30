<?php

declare(strict_types=1);

namespace Robase\Model;

use DateTimeImmutable;

/**
 * One API request. The headers and bodies are set by
 * {@see \Robase\Requests::get()} only. Secrets, phone numbers and message
 * text show as "[masked]".
 */
final class ApiRequest
{
    /**
     * @param string                $id              The Robase-Request-Id value.
     * @param string|null           $errorType       error.type of the response. Null when the request passed.
     * @param array<string, string> $requestHeaders
     * @param array<string, string> $responseHeaders
     */
    public function __construct(
        public readonly string $id,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly string $method,
        public readonly string $path,
        public readonly string $query,
        public readonly int $status,
        public readonly ?string $errorType,
        public readonly ?string $apiKeyId,
        public readonly ?string $ip,
        public readonly ?string $userAgent,
        public readonly int $durationMs,
        public readonly array $requestHeaders,
        public readonly string $requestBody,
        public readonly bool $requestBodyTruncated,
        public readonly array $responseHeaders,
        public readonly string $responseBody,
        public readonly bool $responseBodyTruncated,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        /** @var array<string, string> $requestHeaders */
        $requestHeaders = Hydrate::map($data, 'request_headers') ?? [];
        /** @var array<string, string> $responseHeaders */
        $responseHeaders = Hydrate::map($data, 'response_headers') ?? [];

        return new self(
            id: Hydrate::string($data, 'id'),
            createdAt: Hydrate::dateTime($data, 'created_at'),
            method: Hydrate::string($data, 'method'),
            path: Hydrate::string($data, 'path'),
            query: Hydrate::string($data, 'query'),
            status: Hydrate::int($data, 'status'),
            errorType: Hydrate::nullableString($data, 'error_type'),
            apiKeyId: Hydrate::nullableString($data, 'api_key_id'),
            ip: Hydrate::nullableString($data, 'ip'),
            userAgent: Hydrate::nullableString($data, 'user_agent'),
            durationMs: Hydrate::int($data, 'duration_ms'),
            requestHeaders: $requestHeaders,
            requestBody: Hydrate::string($data, 'request_body'),
            requestBodyTruncated: Hydrate::bool($data, 'request_body_truncated'),
            responseHeaders: $responseHeaders,
            responseBody: Hydrate::string($data, 'response_body'),
            responseBodyTruncated: Hydrate::bool($data, 'response_body_truncated'),
        );
    }
}
