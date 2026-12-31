<?php

declare(strict_types=1);

namespace Robase\Tests;

use PHPUnit\Framework\TestCase;
use Robase\Client;
use Robase\Exception\RobaseException;
use Robase\Exception\ValidationException;
use Robase\Tests\Support\StubTransport;
use Robase\WebhookEvent;

final class EmailsTest extends TestCase
{
    private const EMAIL = [
        'from' => 'Acme <hello@mail.acme.com>',
        'to' => 'ada@example.com',
        'subject' => 'Your receipt',
        'html' => '<p>Thank you.</p>',
    ];

    /**
     * @param list<\Robase\Http\HttpResponse> $queue
     *
     * @return array{Client, StubTransport}
     */
    private function client(array $queue): array
    {
        $transport = new StubTransport($queue);
        $client = new Client('robe_key', 'https://api.test.local', maxRetries: 0, transport: $transport);

        return [$client, $transport];
    }

    public function testSendsOneEmail(): void
    {
        [$client, $transport] = $this->client([StubTransport::json(['id' => 'em_1'])]);

        $id = $client->emails->send(self::EMAIL);

        self::assertSame('em_1', $id);
        self::assertSame('POST', $transport->requests[0]['method']);
        self::assertSame('https://api.test.local/v1/emails', $transport->requests[0]['url']);
        self::assertStringContainsString('"subject":"Your receipt"', (string) $transport->requests[0]['body']);
    }

    public function testSendsAFileAndASchedule(): void
    {
        [$client, $transport] = $this->client([
            StubTransport::json(['id' => 'em_1']),
            StubTransport::json(['id' => 'em_2']),
        ]);

        $client->emails->send(self::EMAIL + [
            'attachments' => [['filename' => 'receipt.pdf', 'content' => base64_encode('pdf')]],
        ]);
        $client->emails->send(self::EMAIL + ['scheduled_at' => '2027-01-15T09:00:00Z']);

        self::assertStringContainsString('"content":"cGRm"', (string) $transport->requests[0]['body']);
        self::assertStringContainsString(
            '"scheduled_at":"2027-01-15T09:00:00Z"',
            (string) $transport->requests[1]['body'],
        );
    }

    public function testMovesAndCancelsAScheduledEmail(): void
    {
        [$client, $transport] = $this->client([
            StubTransport::json(['object' => 'email', 'id' => 'em_1']),
            StubTransport::json(['object' => 'email', 'id' => 'em_1']),
        ]);

        $client->emails->reschedule('em_1', new \DateTimeImmutable('2027-01-16T09:00:00+00:00'));
        $client->emails->cancel('em_1');

        self::assertSame('PATCH', $transport->requests[0]['method']);
        self::assertSame('https://api.test.local/v1/emails/em_1', $transport->requests[0]['url']);
        self::assertStringContainsString('2027-01-16T09:00:00+00:00', (string) $transport->requests[0]['body']);
        self::assertSame('POST', $transport->requests[1]['method']);
        self::assertSame('https://api.test.local/v1/emails/em_1/cancel', $transport->requests[1]['url']);
    }

    public function testSendsABatchAsAList(): void
    {
        [$client, $transport] = $this->client([
            StubTransport::json(['data' => [['id' => 'em_1'], ['id' => 'em_2']]]),
        ]);

        $ids = $client->emails->sendBatch([self::EMAIL, self::EMAIL]);

        self::assertSame(['em_1', 'em_2'], $ids);
        self::assertSame('https://api.test.local/v1/emails/batch', $transport->requests[0]['url']);
        self::assertStringStartsWith('[{', (string) $transport->requests[0]['body']);
    }

    public function testChecksBeforeItCallsTheApi(): void
    {
        [$client, $transport] = $this->client([StubTransport::json(['id' => 'em_1'])]);

        try {
            $client->emails->send(['from' => 'a@b.co', 'to' => [], 'subject' => 's']);
            self::fail('no exception');
        } catch (ValidationException $e) {
            self::assertStringContainsString('to is required', $e->getMessage());
        }
        $this->expectException(ValidationException::class);
        try {
            $client->emails->sendBatch([]);
        } finally {
            self::assertCount(0, $transport->requests);
        }
    }

    public function testReadsAndListsEmails(): void
    {
        $email = ['id' => 'em_1', 'to' => ['ada@example.com'], 'html' => null, 'text' => 'Hello',
            'last_event' => 'delivered', 'created_at' => '2026-12-31T08:00:00Z'];
        [$client, $transport] = $this->client([
            StubTransport::json($email),
            StubTransport::json(['object' => 'list', 'has_more' => true, 'data' => [$email]]),
        ]);

        $got = $client->emails->get('em_1');
        self::assertSame('delivered', $got->lastEvent);
        self::assertNull($got->html);
        self::assertSame(['ada@example.com'], $got->to);

        $page = $client->emails->list(10, 'em_0');
        self::assertSame('https://api.test.local/v1/emails?limit=10&after=em_0', $transport->requests[1]['url']);
        self::assertTrue($page['has_more']);
        self::assertCount(1, $page['data']);
    }

    public function testARefusedSendThrows(): void
    {
        [$client] = $this->client([
            StubTransport::json(
                ['error' => ['type' => 'domain_not_verified', 'message' => 'The domain is not verified.']],
                403,
            ),
        ]);

        try {
            $client->emails->send(self::EMAIL);
            self::fail('no exception');
        } catch (RobaseException $e) {
            self::assertSame('domain_not_verified', $e->getType());
        }
    }

    public function testDomains(): void
    {
        $domain = ['id' => 'dom_1', 'name' => 'mail.acme.com', 'status' => 'pending'];
        [$client, $transport] = $this->client([
            StubTransport::json($domain + ['records' => [['type' => 'TXT', 'name' => 'robase._domainkey.mail']]], 201),
            StubTransport::json(['status' => 'verified'] + $domain),
            StubTransport::json(['object' => 'list', 'has_more' => false, 'data' => [$domain]]),
            StubTransport::json($domain),
            StubTransport::json(['object' => 'domain', 'id' => 'dom_1', 'deleted' => true]),
        ]);

        $created = $client->domains->create('mail.acme.com');
        self::assertSame('TXT', $created->records[0]['type']);
        self::assertSame('verified', $client->domains->verify('dom_1')->status);
        self::assertSame('https://api.test.local/v1/domains/dom_1/verify', $transport->requests[1]['url']);
        self::assertCount(1, $client->domains->list());
        self::assertSame('dom_1', $client->domains->get('dom_1')->id);
        $client->domains->remove('dom_1');
        self::assertSame('DELETE', $transport->requests[4]['method']);
    }

    public function testEmailEventsAreKnown(): void
    {
        self::assertSame(WebhookEvent::EmailBounced, WebhookEvent::tryFrom('email.bounced'));
    }
}
