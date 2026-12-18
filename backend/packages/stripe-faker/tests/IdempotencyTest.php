<?php

use Giftwell\StripeFaker\Exception\ApiConnectionException;
use Giftwell\StripeFaker\Exception\ApiErrorException;
use Giftwell\StripeFaker\Exception\CardException;
use Giftwell\StripeFaker\Exception\IdempotencyException;
use Giftwell\StripeFaker\Exception\InvalidRequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();
});

function storedKeys(): int
{
    return DB::table('stripe_faker_idempotency_keys')->count();
}

it('returns the original result for a repeated request without charging again', function () {
    $first = stripeFaker()->paymentIntents->create(intentParams(), ['idempotency_key' => 'checkout-1']);
    $second = stripeFaker()->paymentIntents->create(intentParams(), ['idempotency_key' => 'checkout-1']);

    expect($second)->toEqual($first)
        ->and(ledger()->charges())->toHaveCount(1);
});

it('treats equivalent metadata values as the same request', function () {
    stripeFaker()->paymentIntents->create(intentParams(['metadata' => ['card_id' => 7]]), ['idempotency_key' => 'k']);
    stripeFaker()->paymentIntents->create(intentParams(['metadata' => ['card_id' => '7']]), ['idempotency_key' => 'k']);

    expect(ledger()->charges())->toHaveCount(1);
});

it('charges separately for different keys', function () {
    stripeFaker()->paymentIntents->create(intentParams(), ['idempotency_key' => 'a']);
    stripeFaker()->paymentIntents->create(intentParams(), ['idempotency_key' => 'b']);

    expect(ledger()->charges())->toHaveCount(2);
});

it('rejects a reused key with different parameters', function () {
    stripeFaker()->paymentIntents->create(intentParams(), ['idempotency_key' => 'k']);

    try {
        stripeFaker()->paymentIntents->create(intentParams(['amount' => 9900]), ['idempotency_key' => 'k']);
        $this->fail('Expected an IdempotencyException.');
    } catch (IdempotencyException $e) {
        expect($e->getHttpStatus())->toBe(400)
            ->and($e->getStripeCode())->toBe('idempotency_key_reused');
    }

    expect(ledger()->charges())->toHaveCount(1);
});

it('rejects a key while its first request is still in progress', function () {
    DB::table('stripe_faker_idempotency_keys')->insert([
        'key' => 'k',
        'request_hash' => hash('sha256', '[5500,"aud","tok_visa",{"card_id":"7"}]'),
        'response' => null,
        'created_at' => now(),
    ]);

    try {
        stripeFaker()->paymentIntents->create(intentParams(), ['idempotency_key' => 'k']);
        $this->fail('Expected an IdempotencyException.');
    } catch (IdempotencyException $e) {
        expect($e->getHttpStatus())->toBe(409)
            ->and($e->getStripeCode())->toBe('idempotency_key_in_use');
    }

    expect(ledger()->charges())->toBeEmpty();
});

it('returns the successful charge when retrying after a dropped connection', function () {
    $params = intentParams(['payment_method' => 'tok_timeout_after_charge']);

    expect(fn () => stripeFaker()->paymentIntents->create($params, ['idempotency_key' => 'k']))
        ->toThrow(ApiConnectionException::class);

    $retry = stripeFaker()->paymentIntents->create($params, ['idempotency_key' => 'k']);

    expect($retry->succeeded())->toBeTrue()
        ->and(ledger()->charges())->toHaveCount(1)
        ->and($retry->id)->toBe(ledger()->charges()[0]->id);
});

it('replays a decline for the same key', function () {
    $params = intentParams(['payment_method' => 'tok_chargeDeclined']);

    expect(fn () => stripeFaker()->paymentIntents->create($params, ['idempotency_key' => 'k']))->toThrow(CardException::class)
        ->and(fn () => stripeFaker()->paymentIntents->create($params, ['idempotency_key' => 'k']))->toThrow(CardException::class);

    expect(ledger()->paymentIntents())->toHaveCount(1);
});

it('releases the key when the request fails before charging', function () {
    $params = intentParams(['payment_method' => 'tok_server_error']);

    expect(fn () => stripeFaker()->paymentIntents->create($params, ['idempotency_key' => 'k']))
        ->toThrow(ApiErrorException::class);

    expect(storedKeys())->toBe(0)
        ->and(ledger()->paymentIntents())->toBeEmpty();
});

it('does not store a key for an invalid request', function () {
    expect(fn () => stripeFaker()->paymentIntents->create(intentParams(['amount' => 0]), ['idempotency_key' => 'k']))
        ->toThrow(InvalidRequestException::class);

    expect(storedKeys())->toBe(0);
});

it('rejects malformed idempotency keys', function (mixed $key) {
    stripeFaker()->paymentIntents->create(intentParams(), ['idempotency_key' => $key]);
})->with(['empty' => '', 'not a string' => 123, 'too long' => str_repeat('k', 256)])
    ->throws(InvalidRequestException::class, 'Invalid idempotency key');
