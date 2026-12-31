# Robase PHP SDK

Official PHP client for the [Robase](https://robase.dev) SMS OTP and
transactional SMS API.

No framework dependencies — just `ext-curl` and `ext-json`. PHP 8.1+.

## Install

```bash
composer require robase/sdk
```

## Quick start

```php
<?php

require 'vendor/autoload.php';

$robase = new Robase\Client(getenv('ROBASE_API_KEY'));

$sent = $robase->otp->send('+2348012345678');
echo $sent->id, ' expires ', $sent->expiresAt?->format('c'), PHP_EOL;

// ...after the user types in the code they received:
$result = $robase->otp->verify($sent->id, '123456');
if ($result->valid) {
    echo "verified\n";
}
```

## Client options

```php
$robase = new Robase\Client(
    apiKey: 'robe_...',
    baseUrl: 'http://localhost:8080',   // default: https://api.robase.dev
    timeout: 10.0,                      // seconds, default: 30.0
    maxRetries: 3,                      // default: 2
    transport: $myTransport,            // default: CurlTransport
    extraHeaders: ['X-App' => 'checkout'],
);
```

Methods take an `$options` array for per-call overrides. OTP send keeps that array where it was and adds an optional `code` after it, so existing positional calls still work:

```php
$robase->sms->send('+2348012345678', 'Shipped!', options: [
    'idempotency_key' => "order-{$orderId}",
    'max_retries' => 0,
    'headers' => ['X-Trace-Id' => $traceId],
]);
```

To route requests through Guzzle or a PSR-18 client, implement
`Robase\Http\Transport` and pass it in — that's also how the test suite stubs
the network.

## API

### OTP

| Method | Endpoint |
|---|---|
| `$robase->otp->send($phoneNumber, $codeLength, $ttlSeconds, $metadata, $options, $code)` | `POST /v1/otp/send` |
| `$robase->otp->sendEmail($email, $codeLength, $ttlSeconds, $metadata, $options, $code, $language)` | `POST /v1/otp/send` |
| `$robase->otp->verify($otpId, $code, $options)` | `POST /v1/otp/verify` |
| `$robase->otp->get($id, $options)` | `GET /v1/otp/{id}` |

```php
$sent = $robase->otp->send(
    phoneNumber: '+2348012345678',  // required, E.164
    codeLength: 6,                  // optional, 4–8, defaults to 6
    ttlSeconds: 600,                // optional, ≤3600, defaults to 600
    metadata: ['user_id' => 'u_123'],
    code: '908172',                 // optional, 4 to 8 digits; omit to generate
);
```

Send the code by email in place of SMS:

```php
$mailed = $robase->otp->sendEmail('user@example.com');
$robase->otp->verify($mailed->id, '123456');
```

A wrong-but-not-yet-exhausted code is **not** an exception — `verify` returns
with `valid` false and `attemptsRemaining` set:

```php
use Robase\Exception\ConflictException;

try {
    $result = $robase->otp->verify($otpId, $code);
    if ($result->valid) {
        // success
    } else {
        printf("wrong code, %d attempts left\n", $result->attemptsRemaining);
    }
} catch (ConflictException $e) {
    // $e->getType() is otp_expired | otp_already_verified | max_attempts_exceeded
}
```

### SMS

| Method | Endpoint |
|---|---|
| `$robase->sms->send($phoneNumber, $message, $metadata, $options)` | `POST /v1/sms/send` |
| `$robase->sms->get($id, $options)` | `GET /v1/sms/{id}` |

```php
$msg = $robase->sms->send(
    phoneNumber: '+2348012345678',
    message: 'Your order #12345 has shipped.',  // ≤918 characters
    metadata: ['order_id' => '12345'],
);
```

`send` returns as soon as the message is queued and charged — the status is
always `pending`. Subscribe to the `sms.delivered` / `sms.failed` webhooks, or
poll `sms->get()`, to learn the outcome.

### Sender IDs

| Method | Endpoint |
|---|---|
| `$client->senderIds->list()` | `GET /v1/sender-ids` |

With more than one approved sender ID, pass `senderId` to choose one for a
request. Without it, the workspace default is used.

```php
$names = $client->senderIds->list();

$message = $client->sms->send(
    '+2348012345678',
    'Your order #12345 has shipped.',
    senderId: 'MAVIPAY',
);
$message->senderId; // the name that was used

$client->otp->send('+2348012345678', senderId: 'MAVIPAY');
```

A name that is not approved for the country throws a `SenderIdException` with
type `sender_id_not_approved`. Nothing is charged.

### Email

| Method | Endpoint |
|---|---|
| `$client->emails->send($params)` | `POST /v1/emails` |
| `$client->emails->sendBatch($emails)` | `POST /v1/emails/batch` |
| `$client->emails->get($id)` | `GET /v1/emails/{id}` |
| `$client->emails->reschedule($id, $at)` | `PATCH /v1/emails/{id}` |
| `$client->emails->cancel($id)` | `POST /v1/emails/{id}/cancel` |
| `$client->emails->list($limit, $after)` | `GET /v1/emails` |
| `$client->domains->create($name)` | `POST /v1/domains` |
| `$client->domains->list()` | `GET /v1/domains` |
| `$client->domains->get($id)` | `GET /v1/domains/{id}` |
| `$client->domains->verify($id)` | `POST /v1/domains/{id}/verify` |
| `$client->domains->remove($id)` | `DELETE /v1/domains/{id}` |

Add a domain, put its DNS records at your DNS host, then verify it. A key
needs the `email:send` scope to send.

```php
$domain = $client->domains->create('mail.acme.com');
// $domain->records has the DNS records to add.
$client->domains->verify($domain->id);

$id = $client->emails->send([
    'from' => 'Acme <hello@mail.acme.com>',
    'to' => 'ada@example.com',
    'subject' => 'Your receipt',
    'html' => '<p>Thank you for your order.</p>',
]);

$email = $client->emails->get($id);
// $email->lastEvent is queued, sent, delivered, bounced, ...
```

A batch has 1 to 100 emails. Each email is checked before one is sent.

Send a file as base64, or send at a later time:

```php
$client->emails->send([
    'from' => 'Acme <orders@mail.acme.com>',
    'to' => 'ada@example.com',
    'subject' => 'Your receipt',
    'html' => '<p>Thank you.</p>',
    'attachments' => [['filename' => 'receipt.pdf', 'content' => base64_encode($pdf)]],
]);

$id = $client->emails->send([
    'from' => 'Acme <billing@mail.acme.com>',
    'to' => 'ada@example.com',
    'subject' => 'Your invoice is due tomorrow',
    'text' => 'Pay invoice 1042.',
    'scheduled_at' => '2027-01-15T09:00:00Z',
]);
$client->emails->cancel($id); // refunds the credits
```

An email takes 20 files and 10 MB at most. A scheduled email takes no
attachments.

### Templates

| Method | Endpoint |
|---|---|
| `$client->templates->create($params)` | `POST /v1/templates` |
| `$client->templates->list($limit, $after)` | `GET /v1/templates` |
| `$client->templates->get($id)` | `GET /v1/templates/{id}` |
| `$client->templates->update($id, $params)` | `PATCH /v1/templates/{id}` |
| `$client->templates->publish($id)` | `POST /v1/templates/{id}/publish` |
| `$client->templates->duplicate($id)` | `POST /v1/templates/{id}/duplicate` |
| `$client->templates->delete($id)` | `DELETE /v1/templates/{id}` |

```php
$id = $client->templates->create([
    'name' => 'Receipt',
    'alias' => 'receipt',
    'subject' => 'Your receipt for order {{{ORDER}}}',
    'html' => '<p>Thank you for order {{{ORDER}}}.</p>',
    'variables' => [['key' => 'ORDER', 'type' => 'string']],
]);
$client->templates->publish($id);

$client->emails->send([
    'from' => 'Acme <billing@mail.acme.com>',
    'to' => 'ada@example.com',
    'template' => ['id' => 'receipt', 'variables' => ['ORDER' => 'A-1042']],
]);
```

A send uses the published content. Publish again after a change.

### Contacts, segments and broadcasts

| Method | Endpoint |
|---|---|
| `$client->segments->create($name)` | `POST /v1/segments` |
| `$client->segments->list($limit, $after)` | `GET /v1/segments` |
| `$client->segments->get($id)` | `GET /v1/segments/{id}` |
| `$client->segments->rename($id, $name)` | `PATCH /v1/segments/{id}` |
| `$client->segments->delete($id)` | `DELETE /v1/segments/{id}` |
| `$client->segments->contacts($id, $limit, $after)` | `GET /v1/segments/{id}/contacts` |
| `$client->contacts->create($params)` | `POST /v1/contacts` |
| `$client->contacts->import($contacts, $segmentId)` | `POST /v1/contacts/import` |
| `$client->contacts->list($limit, $after)` | `GET /v1/contacts` |
| `$client->contacts->get($idOrEmail)` | `GET /v1/contacts/{id}` |
| `$client->contacts->update($idOrEmail, $params)` | `PATCH /v1/contacts/{id}` |
| `$client->contacts->delete($idOrEmail)` | `DELETE /v1/contacts/{id}` |
| `$client->contacts->segments($idOrEmail)` | `GET /v1/contacts/{id}/segments` |
| `$client->contacts->addToSegment($idOrEmail, $segmentId)` | `POST /v1/contacts/{id}/segments/{segment_id}` |
| `$client->contacts->removeFromSegment($idOrEmail, $segmentId)` | `DELETE /v1/contacts/{id}/segments/{segment_id}` |
| `$client->broadcasts->create($params)` | `POST /v1/broadcasts` |
| `$client->broadcasts->list($limit, $after)` | `GET /v1/broadcasts` |
| `$client->broadcasts->get($id)` | `GET /v1/broadcasts/{id}` |
| `$client->broadcasts->update($id, $params)` | `PATCH /v1/broadcasts/{id}` |
| `$client->broadcasts->test($id, $to)` | `POST /v1/broadcasts/{id}/test` |
| `$client->broadcasts->send($id, $at)` | `POST /v1/broadcasts/{id}/send` |
| `$client->broadcasts->cancel($id)` | `POST /v1/broadcasts/{id}/cancel` |
| `$client->broadcasts->duplicate($id)` | `POST /v1/broadcasts/{id}/duplicate` |
| `$client->broadcasts->delete($id)` | `DELETE /v1/broadcasts/{id}` |

```php
$segmentId = $client->segments->create('Newsletter');
$client->contacts->create([
    'email' => 'ada@example.com',
    'first_name' => 'Ada',
    'segments' => [['id' => $segmentId]],
]);

$id = $client->broadcasts->create([
    'segment_id' => $segmentId,
    'from' => 'Acme <news@mail.acme.com>',
    'subject' => 'Hi {{{contact.first_name|there}}}',
    'html' => '<p>News of the month.</p>',
]);
$client->broadcasts->send($id); // or a DateTimeInterface to send later

$broadcast = $client->broadcasts->get($id);
$broadcast['status']; // 'queued', 'sending', 'sent' or 'failed'
```

A broadcast sends one email to each subscribed contact of the segment. Each
email has an unsubscribe link. A second `contacts->create` with the same email
is refused, so an import cannot subscribe a person again. These methods return
arrays as the API gives them.

### Sandbox

A test key starts with `robe_test_`. With a test key, no message reaches a phone
and no real credit is used. `$robase->isTestMode()` reports a test key.

| Method | Endpoint |
|---|---|
| `$robase->sandbox->inbox($params)` | `GET /v1/sandbox/inbox` |
| `$robase->sandbox->reset()` | `POST /v1/sandbox/reset` |

```php
$robase = new Robase\Client(getenv('ROBASE_TEST_KEY'));

$sent = $robase->otp->send('+2348030000000');
$sent->sandboxCode;                    // the code, test keys only

$page = $robase->sandbox->inbox(['phone_number' => '+2348030000000']);
$page->data[0]->body;                  // the full message text
```

The last 4 digits of the phone number select the result:

| Ending | Result |
|---|---|
| `0001` | Failed delivery report, credit refunded |
| `0002` | No delivery report |
| `0003` | Delivered by the fallback route |
| `0004` | Delivered after 60 seconds |
| `0005` | Blocked (SMS only) |
| `0006` | `402 insufficient_credits` |
| `0007` | `429 rate_limited` |
| other | Delivered after 2 seconds |

A test key can call `otp`, `sms`, `sandbox`, `requests` and `events`. Other calls
throw an exception with the type `sandbox_unsupported`.

### Requests and events

Read the API requests of the workspace and the webhook events Robase sent. A test
key reads the sandbox.

| Method | Endpoint |
|---|---|
| `$robase->requests->list($params)` | `GET /v1/requests` |
| `$robase->requests->get($id)` | `GET /v1/requests/{id}` |
| `$robase->events->list($params)` | `GET /v1/events` |
| `$robase->events->get($id)` | `GET /v1/events/{id}` |
| `$robase->events->replay($id)` | `POST /v1/events/{id}/replay` |

```php
// Find the refused requests of the last hour.
$refused = $robase->requests->list([
    'status' => 'error',
    'from' => new DateTimeImmutable('-1 hour'),
]);

// Send each failed webhook again, after you fix the endpoint.
foreach ($robase->events->list(['status' => 'failed'])->data as $event) {
    $robase->events->replay($event->id);
}
```

A request ID is the `Robase-Request-Id` response header. An event ID is the
`X-Robase-Delivery-Id` header of the webhook. A replay goes to the endpoint URL
that is saved now, has the same delivery ID, and needs a full API key.

## Errors

Every non-2xx response throws a subclass of `Robase\Exception\RobaseException`.
Catch the subclass, or inspect `getType()` when several types share a status:

```php
use Robase\Exception\InsufficientCreditsException;
use Robase\Exception\RobaseException;

try {
    $robase->otp->send($phoneNumber);
} catch (InsufficientCreditsException $e) {
    // top up and retry
} catch (RobaseException $e) {
    error_log("{$e->getType()}: {$e->getMessage()} (HTTP {$e->getStatus()})");
}
```

| Exception | HTTP | `getType()` |
|---|---|---|
| `ValidationException` | 400 | `validation_error`, `invalid_phone`, `country_not_supported` |
| `AuthenticationException` | 401 | `unauthorized` |
| `InsufficientCreditsException` | 402 | `insufficient_credits` |
| `SpamDetectedException` | 403 | `spam_detected` |
| `NotFoundException` | 404 | `otp_not_found`, `sms_not_found` |
| `ConflictException` | 409 | `otp_expired`, `otp_already_verified`, `max_attempts_exceeded` |
| `SenderIdException` | 422 | `sender_id_required`, `sender_id_not_approved`, `sender_id_network_pending` |
| `RateLimitException` | 429 | `rate_limited` — see `getRetryAfter()` |
| `ServerException` | 5xx | `internal_error` |
| `ConnectionException` | — | network failure or timeout |

`ValidationException` is also thrown locally, before any request, for obviously
bad arguments — an empty `$phoneNumber`, an over-long `$message`.

When anti-spam blocks a message, `getDetail()` carries `score`, `category` and
`reason`.

## Retries and idempotency

Network errors, `429`s and `5xx`s are retried with exponential backoff and full
jitter, honouring `Retry-After` when the server sends it. Every `POST` carries an
auto-generated `Idempotency-Key`, and a retry reuses the same key — so a retried
send replays the original response instead of charging you twice.

Pass `idempotency_key` in `$options` to reuse a key across processes. Keys are
honoured for 24 hours.

## Webhooks

Robase signs every delivery with `X-Robase-Signature` — a hex HMAC-SHA256 of the
raw body under your webhook secret.

```php
use Robase\Exception\SignatureVerificationException;
use Robase\Webhook;
use Robase\WebhookEvent;

// The raw bytes matter — a re-encoded body won't match the signature.
$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_ROBASE_SIGNATURE'] ?? null;

try {
    $event = Webhook::parse($payload, $signature, $secret);
} catch (SignatureVerificationException) {
    http_response_code(401);
    exit;
}

match ($event->event) {
    WebhookEvent::OtpVerified   => handleVerified($event->string('id')),
    WebhookEvent::SmsDelivered  => handleDelivered($event->string('id')),
    WebhookEvent::CreditLow     => alertLowBalance($event->int('balance')),
    default                     => null,
};

http_response_code(200);
```

Events: `otp.sent`, `otp.delivered`, `otp.verified`, `otp.expired`, `otp.failed`,
`sms.sent`, `sms.delivered`, `sms.failed`, `credit_balance.low`,
`credit_balance.exhausted`, `credit_balance.topped_up`.

## Countries and guides

Robase lists prepaid routes for Nigeria, Ghana, Kenya, South Africa, Benin,
Côte d'Ivoire, the United Kingdom and the United States. The current list and
prices are on the [pricing page](https://robase.dev/pricing) and at
`GET /v1/pricing`.

| Country | SMS OTP API | Transactional SMS API |
| --- | --- | --- |
| Nigeria | [Guide](https://robase.dev/guides/sms-otp-api-nigeria) | [Guide](https://robase.dev/guides/transactional-sms-api-nigeria) |
| Ghana | [Page](https://robase.dev/sms-otp-api/ghana) | [Page](https://robase.dev/transactional-sms-api/ghana) |
| Kenya | [Page](https://robase.dev/sms-otp-api/kenya) | [Page](https://robase.dev/transactional-sms-api/kenya) |
| South Africa | [Page](https://robase.dev/sms-otp-api/south-africa) | [Page](https://robase.dev/transactional-sms-api/south-africa) |
| Benin | [Page](https://robase.dev/sms-otp-api/benin) | [Page](https://robase.dev/transactional-sms-api/benin) |
| Côte d'Ivoire | [Page](https://robase.dev/sms-otp-api/cote-divoire) | [Page](https://robase.dev/transactional-sms-api/cote-divoire) |

API reference: [docs.robase.dev](https://docs.robase.dev).

## Development

```bash
composer install
composer test
```

## License

MIT
