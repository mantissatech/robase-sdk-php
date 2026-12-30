<?php

declare(strict_types=1);

namespace Robase\Tests;

use PHPUnit\Framework\TestCase;
use Robase\Client;
use Robase\Exception\AuthenticationException;
use Robase\Exception\ConflictException;
use Robase\Exception\NotFoundException;
use Robase\Exception\ValidationException;
use Robase\Http\HttpResponse;
use Robase\Tests\Support\StubTransport;
use Robase\Webhook;

final class DeveloperTest extends TestCase
{
    /**
     * @param list<HttpResponse> $queue
     *
     * @return array{Client, StubTransport}
     */
    private function client(array $queue): array
    {
        $transport = new StubTransport($queue);
        $client = new Client('robe_test_key', 'https://api.test.local', maxRetries: 0, transport: $transport);

        return [$client, $transport];
    }

    public function testModeFollowsTheKeyPrefix(): void
    {
        self::assertTrue((new Client('robe_test_abc'))->isTestMode());
        self::assertFalse((new Client('robe_abc'))->isTestMode());
    }

    public function testSandboxInboxAndReset(): void
    {
        [$client, $transport] = $this->client([
            StubTransport::json([
                'data' => [[
                    'id' => 'm1', 'kind' => 'otp', 'phone_number' => '+2348030000000',
                    'body' => 'Your code is 123456', 'outcome' => 'delivered',
                    'created_at' => '2026-12-29T10:00:00Z',
                ]],
                'total' => 1, 'limit' => 50, 'offset' => 0,
            ]),
            StubTransport::json(['credits' => 10000]),
        ]);

        $page = $client->sandbox->inbox(['phone_number' => '+2348030000000', 'limit' => 50]);
        self::assertSame('GET', $transport->requests[0]['method']);
        self::assertSame(
            'https://api.test.local/v1/sandbox/inbox?phone_number=%2B2348030000000&limit=50',
            $transport->requests[0]['url'],
        );
        self::assertSame(1, $page->total);
        self::assertSame('Your code is 123456', $page->data[0]->body);

        self::assertSame(10000, $client->sandbox->reset());
        self::assertSame('https://api.test.local/v1/sandbox/reset', $transport->requests[1]['url']);
    }

    public function testSandboxOnlyForALiveKey(): void
    {
        [$client] = $this->client([
            StubTransport::json(['error' => ['type' => 'sandbox_only', 'message' => 'needs a test key']], 403),
        ]);

        try {
            $client->sandbox->inbox();
            self::fail('expected an exception');
        } catch (AuthenticationException $error) {
            self::assertSame('sandbox_only', $error->getType());
        }
    }

    public function testOtpSendReadsTheSandboxCode(): void
    {
        [$client] = $this->client([
            StubTransport::json(['id' => 'o1', 'status' => 'pending', 'sandbox' => ['code' => '123456']]),
            StubTransport::json(['id' => 'o2', 'status' => 'pending']),
        ]);

        self::assertSame('123456', $client->otp->send('+2348030000000')->sandboxCode);
        self::assertNull($client->otp->send('+2348030000000')->sandboxCode);
    }

    public function testRequestsListAndGet(): void
    {
        [$client, $transport] = $this->client([
            StubTransport::json([
                'data' => [[
                    'id' => 'req_1', 'method' => 'POST', 'path' => '/v1/sms/send', 'status' => 403,
                    'error_type' => 'prefix_blocked', 'duration_ms' => 4,
                ]],
                'total' => 1, 'limit' => 25, 'offset' => 0,
            ]),
            StubTransport::json([
                'id' => 'req_1', 'method' => 'POST', 'path' => '/v1/sms/send', 'status' => 403,
                'request_headers' => ['Content-Type' => 'application/json'], 'request_body' => '{}',
            ]),
            StubTransport::json(['error' => ['type' => 'request_not_found', 'message' => 'request not found']], 404),
        ]);

        $from = new \DateTimeImmutable('2026-12-29T10:00:00+00:00');
        $page = $client->requests->list(['status' => 'error', 'method' => null, 'from' => $from]);
        self::assertSame(
            'https://api.test.local/v1/requests?status=error&from=2026-12-29T10%3A00%3A00%2B00%3A00',
            $transport->requests[0]['url'],
        );
        self::assertSame('prefix_blocked', $page->data[0]->errorType);

        $one = $client->requests->get('req_1');
        self::assertSame('https://api.test.local/v1/requests/req_1', $transport->requests[1]['url']);
        self::assertSame('{}', $one->requestBody);
        self::assertSame(['Content-Type' => 'application/json'], $one->requestHeaders);

        $this->expectException(NotFoundException::class);
        $client->requests->get('req_x');
    }

    public function testRequestsGetNeedsAnId(): void
    {
        [$client, $transport] = $this->client([StubTransport::json([])]);

        try {
            $client->requests->get('');
            self::fail('expected an exception');
        } catch (ValidationException) {
            self::assertSame(0, $transport->count());
        }
    }

    public function testEventsListGetReplay(): void
    {
        [$client, $transport] = $this->client([
            StubTransport::json([
                'data' => [[
                    'id' => 'd-1', 'type' => 'sms.failed', 'status' => 'failed', 'status_code' => 500,
                    'url' => 'https://example.com/hook', 'attempt_count' => 3,
                ]],
                'total' => 1, 'limit' => 25, 'offset' => 0,
            ]),
            StubTransport::json([
                'id' => 'd-1', 'type' => 'sms.failed', 'status' => 'failed', 'attempt_count' => 3,
                'attempts' => [['attempt' => 1, 'trigger' => 'auto', 'status_code' => 500]],
            ]),
            StubTransport::json(['id' => 'd-1', 'type' => 'sms.failed', 'status' => 'pending'], 202),
            StubTransport::json(['error' => ['type' => 'webhook_not_configured', 'message' => 'save a URL']], 409),
        ]);

        $page = $client->events->list(['status' => 'failed', 'type' => 'sms.failed']);
        self::assertSame('https://api.test.local/v1/events?status=failed&type=sms.failed', $transport->requests[0]['url']);
        self::assertSame(500, $page->data[0]->statusCode);

        $one = $client->events->get('d-1');
        self::assertSame('auto', $one->attempts[0]['trigger']);

        $replayed = $client->events->replay('d-1');
        self::assertSame('POST', $transport->requests[2]['method']);
        self::assertSame('https://api.test.local/v1/events/d-1/replay', $transport->requests[2]['url']);
        self::assertSame('pending', $replayed->status);

        try {
            $client->events->replay('d-2');
            self::fail('expected an exception');
        } catch (ConflictException $error) {
            self::assertSame('webhook_not_configured', $error->getType());
        }
    }

    public function testWebhookPayloadReadsTheMode(): void
    {
        $secret = 'whsec_test';
        $body = '{"event":"sms.sent","timestamp":"2026-12-29T10:00:00Z","mode":"test","data":{"id":"m1"}}';
        $payload = Webhook::parse($body, hash_hmac('sha256', $body, $secret), $secret);
        self::assertTrue($payload->isTest());

        $live = '{"event":"sms.sent","timestamp":"2026-12-29T10:00:00Z","data":{"id":"m1"}}';
        self::assertFalse(Webhook::parse($live, hash_hmac('sha256', $live, $secret), $secret)->isTest());
    }
}
