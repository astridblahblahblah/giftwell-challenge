<?php

use Giftwell\StripeFaker\Event;
use Giftwell\StripeFaker\StripeFaker;
use Giftwell\StripeFaker\Webhook;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use PHPUnit\Framework\AssertionFailedError;

beforeEach(function () {
    Sleep::fake();
    config([
        'stripe-faker.webhook_url' => 'https://app.test/api/webhooks/stripe',
        'stripe-faker.webhook_secret' => 'whsec_test_secret',
    ]);
});

it('lists successful charges', function () {
    stripeFaker()->paymentIntents->create(intentParams(['amount' => 1999]));
    rescue(fn () => stripeFaker()->paymentIntents->create(intentParams(['payment_method' => 'tok_chargeDeclined'])), report: false);

    $this->artisan('stripe-faker:charges')
        ->expectsOutputToContain('19.99 AUD')
        ->expectsOutputToContain('1 successful charge(s) totalling 19.99.')
        ->assertSuccessful();
});

it('includes unsuccessful intents with --all', function () {
    rescue(fn () => stripeFaker()->paymentIntents->create(intentParams(['payment_method' => 'tok_chargeDeclined'])), report: false);

    $this->artisan('stripe-faker:charges', ['--all' => true])
        ->expectsOutputToContain('requires_payment_method')
        ->assertSuccessful();
});

it('says when there are no charges', function () {
    $this->artisan('stripe-faker:charges')->expectsOutputToContain('No charges yet.')->assertSuccessful();
});

it('delivers signed webhooks and marks them delivered', function () {
    Http::fake(['app.test/*' => Http::response(['received' => true])]);
    stripeFaker()->paymentIntents->create(intentParams());

    $this->artisan('stripe-faker:send-webhooks')->assertSuccessful();

    Http::assertSent(function (Request $request) {
        $event = Webhook::constructEvent($request->body(), $request->header('Stripe-Signature')[0], 'whsec_test_secret');

        return $request->url() === 'https://app.test/api/webhooks/stripe'
            && $event->type === Event::PAYMENT_INTENT_SUCCEEDED;
    });
    expect(ledger()->events(undeliveredOnly: true))->toBeEmpty();
});

it('keeps events for retry when the endpoint fails', function () {
    Http::fake(['*' => Http::response('nope', 500)]);
    stripeFaker()->paymentIntents->create(intentParams());

    $this->artisan('stripe-faker:send-webhooks')->assertFailed();

    expect(ledger()->events(undeliveredOnly: true))->toHaveCount(1);
});

it('delivers to an overridden url', function () {
    Http::fake();
    stripeFaker()->paymentIntents->create(intentParams());

    $this->artisan('stripe-faker:send-webhooks', ['--url' => 'http://other.test/hook'])->assertSuccessful();

    Http::assertSent(fn (Request $request) => $request->url() === 'http://other.test/hook');
});

it('exposes charges to tests', function () {
    stripeFaker()->paymentIntents->create(intentParams());
    stripeFaker()->paymentIntents->create(intentParams());

    StripeFaker::assertChargedTimes(2);
    expect(StripeFaker::charges())->toHaveCount(2);
});

it('fails the assertion when the charge count differs', function () {
    stripeFaker()->paymentIntents->create(intentParams());

    StripeFaker::assertChargedTimes(0);
})->throws(AssertionFailedError::class, 'Expected 0 successful charge(s), but StripeFaker processed 1.');
