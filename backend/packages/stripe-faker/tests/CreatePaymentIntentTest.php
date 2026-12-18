<?php

use Giftwell\StripeFaker\Exception\ApiConnectionException;
use Giftwell\StripeFaker\Exception\ApiErrorException;
use Giftwell\StripeFaker\Exception\CardException;
use Giftwell\StripeFaker\Exception\InvalidRequestException;
use Giftwell\StripeFaker\Ledger;
use Giftwell\StripeFaker\PaymentIntent;
use Giftwell\StripeFaker\StripeFakerClient;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function intentParams(array $overrides = []): array
{
    return array_merge([
        'amount' => 5500,
        'currency' => 'aud',
        'payment_method' => 'tok_visa',
        'confirm' => true,
        'metadata' => ['card_id' => 7],
    ], $overrides);
}

function stripeFaker(): StripeFakerClient
{
    return app(StripeFakerClient::class);
}

function ledger(): Ledger
{
    return app(Ledger::class);
}

it('charges a succeeding card', function () {
    $intent = stripeFaker()->paymentIntents->create(intentParams());

    expect($intent->id)->toStartWith('pi_')
        ->and($intent->amount)->toBe(5500)
        ->and($intent->currency)->toBe('aud')
        ->and($intent->status)->toBe(PaymentIntent::STATUS_SUCCEEDED)
        ->and($intent->metadata)->toBe(['card_id' => '7'])
        ->and(ledger()->charges())->toHaveCount(1);

    Sleep::assertNeverSlept();
});

it('charges a slow card after a delay', function () {
    stripeFaker()->paymentIntents->create(intentParams(['payment_method' => 'tok_slow']));

    Sleep::assertSlept(fn ($duration) => $duration->totalMilliseconds === 2500.0);
    expect(ledger()->charges())->toHaveCount(1);
});

it('declines without charging', function () {
    try {
        stripeFaker()->paymentIntents->create(intentParams(['payment_method' => 'tok_chargeDeclined']));
        $this->fail('Expected a CardException.');
    } catch (CardException $e) {
        expect($e->getDeclineCode())->toBe('generic_decline')
            ->and($e->getHttpStatus())->toBe(402)
            ->and($e->getPaymentIntentId())->toStartWith('pi_');
    }

    expect(ledger()->charges())->toBeEmpty()
        ->and(ledger()->paymentIntents(PaymentIntent::STATUS_REQUIRES_PAYMENT_METHOD))->toHaveCount(1);
});

it('charges and then drops the connection', function () {
    expect(fn () => stripeFaker()->paymentIntents->create(intentParams(['payment_method' => 'tok_timeout_after_charge'])))
        ->toThrow(ApiConnectionException::class);

    expect(ledger()->charges())->toHaveCount(1);
    Sleep::assertSlept(fn ($duration) => $duration->totalMilliseconds === 1000.0);
});

it('fails with a server error before charging', function () {
    expect(fn () => stripeFaker()->paymentIntents->create(intentParams(['payment_method' => 'tok_server_error'])))
        ->toThrow(ApiErrorException::class, 'An unknown error occurred');

    expect(ledger()->paymentIntents())->toBeEmpty();
});

it('rejects amounts that are not a positive number of cents', function (mixed $amount) {
    stripeFaker()->paymentIntents->create(intentParams(['amount' => $amount]));
})->with([
    'float' => 55.5,
    'numeric string' => '5500',
    'zero' => 0,
    'negative' => -100,
    'missing' => null,
])->throws(InvalidRequestException::class, 'Invalid positive integer');

it('rejects invalid parameters', function (array $overrides, string $param) {
    try {
        stripeFaker()->paymentIntents->create(intentParams($overrides));
        $this->fail('Expected an InvalidRequestException.');
    } catch (InvalidRequestException $e) {
        expect($e->getParam())->toBe($param);
    }

    expect(ledger()->paymentIntents())->toBeEmpty();
})->with([
    'unknown token' => [['payment_method' => 'tok_mastercard'], 'payment_method'],
    'missing token' => [['payment_method' => null], 'payment_method'],
    'bad currency' => [['currency' => 'dollars'], 'currency'],
    'unconfirmed' => [['confirm' => false], 'confirm'],
    'nested metadata' => [['metadata' => ['a' => ['b']]], 'metadata'],
    'list metadata' => [['metadata' => 'card'], 'metadata'],
    'long metadata key' => [['metadata' => [str_repeat('k', 41) => 'v']], 'metadata'],
    'long metadata value' => [['metadata' => ['k' => str_repeat('v', 501)]], 'metadata'],
]);

it('normalises currency and metadata', function () {
    $intent = stripeFaker()->paymentIntents->create(intentParams([
        'currency' => 'AUD',
        'metadata' => ['flag' => true, 'empty' => null, 'count' => 3],
    ]));

    expect($intent->currency)->toBe('aud')
        ->and($intent->metadata)->toBe(['flag' => 'true', 'empty' => '', 'count' => '3']);
});
