<?php

use Giftwell\StripeFaker\Event;
use Giftwell\StripeFaker\Exception\IdempotencyException;
use Giftwell\StripeFaker\PaymentIntent;
use Giftwell\StripeFaker\SearchResult;

function samplePaymentIntent(string $status = PaymentIntent::STATUS_SUCCEEDED): PaymentIntent
{
    return new PaymentIntent('pi_123', 5500, 'aud', $status, 'tok_visa', ['card_id' => '42'], 1_760_000_000);
}

it('round-trips a payment intent through an array', function () {
    $intent = samplePaymentIntent();

    expect(PaymentIntent::fromArray($intent->toArray()))->toEqual($intent)
        ->and($intent->toArray())->toMatchArray(['object' => 'payment_intent', 'amount_received' => 5500]);
});

it('reports nothing received for an unsuccessful intent', function () {
    expect(samplePaymentIntent(PaymentIntent::STATUS_REQUIRES_PAYMENT_METHOD)->toArray()['amount_received'])->toBe(0);
});

it('rejects malformed payment intent data', function () {
    PaymentIntent::fromArray(['id' => 'pi_1', 'amount' => '55.00']);
})->throws(UnexpectedValueException::class);

it('exposes the payment intent an event is about', function () {
    $event = Event::fromArray([
        'id' => 'evt_1',
        'type' => Event::PAYMENT_INTENT_SUCCEEDED,
        'created' => 1_760_000_000,
        'data' => ['object' => samplePaymentIntent()->toArray()],
    ]);

    expect($event->paymentIntent())->toEqual(samplePaymentIntent())
        ->and($event->toArray()['object'])->toBe('event');
});

it('rejects events with a missing object', function () {
    Event::fromArray(['id' => 'evt_1', 'type' => 'x', 'created' => 1]);
})->throws(UnexpectedValueException::class);

it('iterates search results', function () {
    $result = new SearchResult([samplePaymentIntent()]);

    expect($result)->toHaveCount(1)
        ->and($result->first()?->id)->toBe('pi_123')
        ->and(iterator_to_array($result))->toHaveCount(1)
        ->and((new SearchResult([]))->first())->toBeNull();
});

it('distinguishes idempotency conflicts', function () {
    expect(IdempotencyException::inProgress('k')->getHttpStatus())->toBe(409)
        ->and(IdempotencyException::parametersMismatch('k')->getHttpStatus())->toBe(400);
});
