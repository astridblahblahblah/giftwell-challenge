<?php

use Giftwell\StripeFaker\Exception\AuthenticationException;
use Giftwell\StripeFaker\Service\PaymentIntentService;
use Giftwell\StripeFaker\StripeFakerClient;

it('is bound as a singleton in the container', function () {
    expect(app(StripeFakerClient::class))
        ->toBeInstanceOf(StripeFakerClient::class)
        ->toBe(app(StripeFakerClient::class));
});

it('rejects live or malformed keys', function (string $key) {
    new StripeFakerClient($key, app(PaymentIntentService::class));
})->with(['sk_live_123', 'pk_test_123', ''])->throws(AuthenticationException::class);

it('creates its tables', function () {
    expect(Schema::hasTable('stripe_faker_payment_intents'))->toBeTrue()
        ->and(Schema::hasTable('stripe_faker_idempotency_keys'))->toBeTrue()
        ->and(Schema::hasTable('stripe_faker_events'))->toBeTrue();
});
