<?php

declare(strict_types=1);

namespace Robase\Tests;

use PHPUnit\Framework\TestCase;
use Robase\Client;
use Robase\Tests\Support\StubTransport;

final class AudienceTest extends TestCase
{
    private const BASE = 'https://api.test.local/v1';

    /**
     * @param array<string, mixed> $answer
     *
     * @return array{Client, StubTransport}
     */
    private function client(array $answer, int $calls): array
    {
        $transport = new StubTransport(array_map(static fn () => StubTransport::json($answer), range(1, $calls)));
        $client = new Client('robe_key', 'https://api.test.local', maxRetries: 0, transport: $transport);

        return [$client, $transport];
    }

    /** @return list<string> */
    private static function calls(StubTransport $transport): array
    {
        return array_map(
            static fn (array $r): string => $r['method'] . ' ' . substr((string) $r['url'], strlen(self::BASE)),
            $transport->requests,
        );
    }

    public function testTemplates(): void
    {
        [$client, $transport] = $this->client(['object' => 'template', 'id' => 'tpl_1', 'name' => 'Receipt'], 8);

        $id = $client->templates->create(['name' => 'Receipt', 'alias' => 'receipt', 'html' => '<p>{{{ORDER}}}</p>']);
        self::assertSame('tpl_1', $id);
        self::assertStringContainsString('"alias":"receipt"', (string) $transport->requests[0]['body']);
        self::assertSame('Receipt', $client->templates->get('my alias')['name']);
        $client->templates->update('tpl_1', ['subject' => 'New']);
        $client->templates->publish('tpl_1');
        self::assertSame('tpl_1', $client->templates->duplicate('tpl_1'));
        $client->templates->delete('tpl_1');
        $client->templates->list(5, 'tpl_0');
        // A template send needs no sender and no subject.
        $client->emails->send(['to' => 'ada@example.com', 'template' => ['id' => 'receipt', 'variables' => ['ORDER' => 'A-1']]]);

        self::assertSame([
            'POST /templates',
            'GET /templates/my%20alias',
            'PATCH /templates/tpl_1',
            'POST /templates/tpl_1/publish',
            'POST /templates/tpl_1/duplicate',
            'DELETE /templates/tpl_1',
            'GET /templates?limit=5&after=tpl_0',
            'POST /emails',
        ], self::calls($transport));
        self::assertStringContainsString('"template":{"id":"receipt"', (string) $transport->requests[7]['body']);
    }

    public function testContactsAndSegments(): void
    {
        [$client, $transport] = $this->client(
            ['object' => 'list', 'id' => 'con_1', 'has_more' => true, 'data' => [['id' => 'x'], 'bad']],
            14,
        );

        self::assertSame('con_1', $client->contacts->create(['email' => 'ada@example.com', 'segments' => [['id' => 'seg_1']]]));
        $page = $client->contacts->list(2);
        self::assertTrue($page['has_more']);
        self::assertSame([['id' => 'x']], $page['data']);
        $client->contacts->get('ada@example.com');
        $client->contacts->update('con_1', ['unsubscribed' => true, 'properties' => ['plan' => null]]);
        self::assertStringContainsString('"plan":null', (string) $transport->requests[3]['body']);
        $client->contacts->segments('con_1');
        $client->contacts->addToSegment('con_1', 'seg_2');
        $client->contacts->removeFromSegment('con_1', 'seg_2');
        $client->contacts->delete('con_1');

        self::assertSame('con_1', $client->segments->create('News'));
        $client->segments->list();
        $client->segments->get('seg_1');
        $client->segments->rename('seg_1', 'VIP');
        $client->segments->contacts('seg_1', null, 'con_9');
        $client->segments->delete('seg_1');

        self::assertSame([
            'POST /contacts',
            'GET /contacts?limit=2',
            'GET /contacts/ada%40example.com',
            'PATCH /contacts/con_1',
            'GET /contacts/con_1/segments',
            'POST /contacts/con_1/segments/seg_2',
            'DELETE /contacts/con_1/segments/seg_2',
            'DELETE /contacts/con_1',
            'POST /segments',
            'GET /segments',
            'GET /segments/seg_1',
            'PATCH /segments/seg_1',
            'GET /segments/seg_1/contacts?after=con_9',
            'DELETE /segments/seg_1',
        ], self::calls($transport));
    }

    public function testBroadcasts(): void
    {
        [$client, $transport] = $this->client(['object' => 'broadcast', 'id' => 'brd_1', 'status' => 'queued'], 9);

        $id = $client->broadcasts->create([
            'segment_id' => 'seg_1',
            'from' => 'Acme <news@mail.acme.com>',
            'subject' => 'Hi {{{contact.first_name|there}}}',
            'html' => '<p>News</p>',
        ]);
        self::assertSame('brd_1', $id);
        $client->broadcasts->update($id, ['subject' => 'New']);
        $client->broadcasts->send($id);
        // No time: no body, so the send starts now.
        self::assertNull($transport->requests[2]['body']);
        $client->broadcasts->send($id, new \DateTimeImmutable('2027-01-20T09:00:00+00:00'));
        self::assertStringContainsString('"scheduled_at":"2027-01-20T09:00:00+00:00"', (string) $transport->requests[3]['body']);
        $client->broadcasts->cancel($id);
        self::assertSame('queued', $client->broadcasts->get($id)['status']);
        self::assertSame('brd_1', $client->broadcasts->duplicate($id));
        $client->broadcasts->delete($id);
        $client->broadcasts->list(3);

        self::assertSame([
            'POST /broadcasts',
            'PATCH /broadcasts/brd_1',
            'POST /broadcasts/brd_1/send',
            'POST /broadcasts/brd_1/send',
            'POST /broadcasts/brd_1/cancel',
            'GET /broadcasts/brd_1',
            'POST /broadcasts/brd_1/duplicate',
            'DELETE /broadcasts/brd_1',
            'GET /broadcasts?limit=3',
        ], self::calls($transport));
    }

    public function testImportAndTestSend(): void
    {
        [$client, $transport] = $this->client(
            ['object' => 'contact_import', 'created' => 1, 'existing' => 0, 'invalid' => [], 'data' => [['id' => 'em_1']]],
            3,
        );

        $out = $client->contacts->import([['email' => 'ada@example.com']], 'seg_1');
        self::assertSame(1, $out['created']);
        self::assertSame(
            ['contacts' => [['email' => 'ada@example.com']], 'segment_id' => 'seg_1'],
            json_decode((string) $transport->requests[0]['body'], true),
        );
        $client->contacts->import([['email' => 'bob@example.com']]);
        self::assertStringNotContainsString('segment_id', (string) $transport->requests[1]['body']);
        self::assertSame(['em_1'], $client->broadcasts->test('brd_1', ['me@example.com']));
        self::assertSame(['to' => ['me@example.com']], json_decode((string) $transport->requests[2]['body'], true));
        self::assertSame(
            ['POST /contacts/import', 'POST /contacts/import', 'POST /broadcasts/brd_1/test'],
            self::calls($transport),
        );
    }
}
