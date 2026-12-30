<?php

declare(strict_types=1);

namespace Robase\Tests;

use PHPUnit\Framework\TestCase;
use Robase\Client;
use Robase\Exception\SenderIdException;
use Robase\Http\HttpResponse;
use Robase\Tests\Support\StubTransport;

final class SenderIdsTest extends TestCase
{
    /**
     * @param list<HttpResponse> $queue
     *
     * @return array{Client, StubTransport}
     */
    private function client(array $queue): array
    {
        $transport = new StubTransport($queue);
        $client = new Client('robe_key', 'https://api.test.local', maxRetries: 0, transport: $transport);

        return [$client, $transport];
    }

    public function testListsTheApprovedNames(): void
    {
        [$client, $transport] = $this->client([
            StubTransport::json(['data' => [[
                'sender_id' => 'MAVIPAY', 'country_code' => 'NG', 'traffic' => 'both', 'default' => true,
                'networks' => ['mtn' => 'approved', 'glo' => 'pending'],
            ]]]),
        ]);

        $names = $client->senderIds->list();

        self::assertSame('GET', $transport->requests[0]['method']);
        self::assertSame('https://api.test.local/v1/sender-ids', $transport->requests[0]['url']);
        self::assertCount(1, $names);
        self::assertSame('MAVIPAY', $names[0]->senderId);
        self::assertTrue($names[0]->default);
        self::assertSame('pending', $names[0]->networks['glo']);
    }

    public function testSendsCarryTheSenderId(): void
    {
        [$client, $transport] = $this->client([
            StubTransport::json(['id' => 'm1', 'status' => 'pending', 'sender_id' => 'MAVIPAY']),
            StubTransport::json(['id' => 'o1', 'status' => 'pending', 'sender_id' => 'MAVIPAY']),
            StubTransport::json(['id' => 'm2', 'status' => 'pending']),
        ]);

        $sms = $client->sms->send('+2348012345678', 'Your order shipped.', senderId: 'MAVIPAY');
        $otp = $client->otp->send('+2348012345678', senderId: 'MAVIPAY');
        $plain = $client->sms->send('+2348012345678', 'Your order shipped.');

        self::assertSame('MAVIPAY', json_decode((string) $transport->requests[0]['body'], true)['sender_id']);
        self::assertSame('MAVIPAY', json_decode((string) $transport->requests[1]['body'], true)['sender_id']);
        self::assertArrayNotHasKey('sender_id', json_decode((string) $transport->requests[2]['body'], true));
        self::assertSame('MAVIPAY', $sms->senderId);
        self::assertSame('MAVIPAY', $otp->senderId);
        self::assertNull($plain->senderId);
    }

    public function testNotApprovedThrowsSenderIdException(): void
    {
        [$client] = $this->client([
            StubTransport::json(
                ['error' => ['type' => 'sender_id_not_approved', 'message' => 'Sender ID is not approved for this country.']],
                422,
            ),
        ]);

        try {
            $client->sms->send('+2348012345678', 'Hi', senderId: 'NOPE');
            self::fail('expected an exception');
        } catch (SenderIdException $error) {
            self::assertSame('sender_id_not_approved', $error->getType());
        }
    }
}
