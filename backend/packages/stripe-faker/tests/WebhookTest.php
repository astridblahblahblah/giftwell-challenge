<?php

use Giftwell\StripeFaker\Event;
use Giftwell\StripeFaker\Exception\ApiConnectionException;
use Giftwell\StripeFaker\Exception\ApiErrorException;
use Giftwell\StripeFaker\Exception\CardException;
use Giftwell\StripeFaker\Exception\SignatureVerificationException;
use Giftwell\StripeFaker\Webhook;
use Giftwell\StripeFaker\WebhookSignature;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();
});

const TEST_WEBHOOK_SECRET = 'whsec_test_secret';

function eventPayload(): string
{
    return json_encode([
        'id' => 'evt_1',
        'object' => 'event',
        'type' => Event::PAYMENT_INTENT_SUCCEEDED,
        'created' => time(),
        'data' => ['object' => samplePaymentIntent()->toArray()],
    ], JSON_THROW_ON_ERROR);
}

it('emits an event for each processed payment intent', function () {
    stripeFaker()->paymentIntents->create(intentParams());
    rescue(fn () => stripeFaker()->paymentIntents->create(intentParams(['payment_method' => 'tok_chargeDeclined'])), report: false);
    rescue(fn () => stripeFaker()->paymentIntents->create(intentParams(['payment_method' => 'tok_timeout_after_charge'])), report: false);
    rescue(fn () => stripeFaker()->paymentIntents->create(intentParams(['payment_method' => 'tok_server_error'])), report: false);

    expect(array_map(fn (Event $event) => $event->type, ledger()->events()))->toBe([
        Event::PAYMENT_INTENT_SUCCEEDED,
        Event::PAYMENT_INTENT_PAYMENT_FAILED,
        Event::PAYMENT_INTENT_SUCCEEDED,
    ]);
});

it('does not emit duplicate events for idempotent replays', function () {
    stripeFaker()->paymentIntents->create(intentParams(), ['idempotency_key' => 'k']);
    stripeFaker()->paymentIntents->create(intentParams(), ['idempotency_key' => 'k']);

    expect(ledger()->events())->toHaveCount(1);
});

it('carries the payment intent in the event', function () {
    $intent = stripeFaker()->paymentIntents->create(intentParams());

    expect(ledger()->events()[0]->paymentIntent())->toEqual($intent);
});

it('tracks which events have been delivered', function () {
    stripeFaker()->paymentIntents->create(intentParams());
    stripeFaker()->paymentIntents->create(intentParams());

    ledger()->markEventDelivered(ledger()->events()[0]->id);

    expect(ledger()->events(undeliveredOnly: true))->toHaveCount(1);
});

it('constructs an event from a correctly signed payload', function () {
    $payload = eventPayload();
    $header = WebhookSignature::header($payload, TEST_WEBHOOK_SECRET, time());

    $event = Webhook::constructEvent($payload, $header, TEST_WEBHOOK_SECRET);

    expect($event->type)->toBe(Event::PAYMENT_INTENT_SUCCEEDED)
        ->and($event->paymentIntent()->id)->toBe('pi_123');
});

it('accepts a header with several signatures when one matches', function () {
    $payload = eventPayload();
    $valid = WebhookSignature::header($payload, TEST_WEBHOOK_SECRET, time());

    expect(Webhook::constructEvent($payload, $valid.',v1=deadbeef', TEST_WEBHOOK_SECRET))->toBeInstanceOf(Event::class);
});

it('rejects payloads that fail verification', function (Closure $header, string $message, ?string $payload = null) {
    $signed = eventPayload();

    Webhook::constructEvent($payload ?? $signed, $header($signed), TEST_WEBHOOK_SECRET);
})->with([
    'tampered payload' => [
        fn (string $payload) => WebhookSignature::header($payload, TEST_WEBHOOK_SECRET, time()),
        'No signatures found matching',
        '{"id":"evt_forged"}',
    ],
    'wrong secret' => [
        fn (string $payload) => WebhookSignature::header($payload, 'whsec_other', time()),
        'No signatures found matching',
    ],
    'stale timestamp' => [
        fn (string $payload) => WebhookSignature::header($payload, TEST_WEBHOOK_SECRET, time() - 301),
        'Timestamp outside the tolerance zone',
    ],
    'missing header' => [fn () => '', 'Unable to extract timestamp'],
    'malformed header' => [fn () => 't=abc,v0=123', 'Unable to extract timestamp'],
])->throws(SignatureVerificationException::class);

it('rejects a correctly signed payload that is not JSON', function () {
    $header = WebhookSignature::header('not json', TEST_WEBHOOK_SECRET, time());

    Webhook::constructEvent('not json', $header, TEST_WEBHOOK_SECRET);
})->throws(UnexpectedValueException::class, 'Invalid payload');

it('keeps exception classes distinct for callers', function () {
    expect(new ApiConnectionException('x'))->toBeInstanceOf(ApiErrorException::class)
        ->and(new CardException('x', 'generic_decline'))->toBeInstanceOf(ApiErrorException::class)
        ->and(new SignatureVerificationException('x'))->not->toBeInstanceOf(ApiErrorException::class);
});
