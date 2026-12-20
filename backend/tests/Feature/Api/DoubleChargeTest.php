<?php

use App\Models\Campaign;
use App\Models\Card;
use App\Models\Donation;
use Giftwell\StripeFaker\StripeFaker;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;

// Ticket 1: "I was charged twice."

beforeEach(function () {
    Mail::fake();
    Sleep::fake();
});

it('charges once when the same checkout is submitted twice', function () {
    $card = Card::factory()->create();
    $payload = checkoutPayload($card, Campaign::factory()->create());

    $first = $this->postJson('/api/donations', $payload)->assertCreated();
    $this->postJson('/api/donations', $payload) // second click on Pay
        ->assertOk()
        ->assertJsonPath('id', $first->json('id'));

    StripeFaker::assertChargedTimes(1);
    expect(Donation::count())->toBe(1);
    Mail::assertSentCount(1);
});

it('refuses a second payment while the first is still processing', function () {
    $card = Card::factory()->create();
    $lock = Cache::lock("checkout:card:{$card->id}", 30);
    $lock->get();

    $this->postJson('/api/donations', checkoutPayload($card, Campaign::factory()->create()))
        ->assertConflict();

    StripeFaker::assertChargedTimes(0);
    $lock->release();
});

it('refuses to charge a different donor for a card that is already paid for', function () {
    $card = Card::factory()->create();
    $campaign = Campaign::factory()->create();
    $this->postJson('/api/donations', checkoutPayload($card, $campaign))->assertCreated();

    $this->postJson('/api/donations', ['donor_email' => 'someone@example.com'] + checkoutPayload($card, $campaign))
        ->assertConflict();

    StripeFaker::assertChargedTimes(1);
});

it('lets the donor try another payment method after a decline', function () {
    $card = Card::factory()->create();
    $campaign = Campaign::factory()->create();

    $this->postJson('/api/donations', checkoutPayload($card, $campaign, 'tok_chargeDeclined'))
        ->assertUnprocessable();
    $this->postJson('/api/donations', checkoutPayload($card, $campaign, 'tok_visa'))
        ->assertCreated();

    StripeFaker::assertChargedTimes(1);
    expect(Donation::sole()->status->value)->toBe('paid');
});

it('sends the same idempotency key to Stripe when the same attempt is retried', function () {
    $card = Card::factory()->create();
    $campaign = Campaign::factory()->create();
    $payload = checkoutPayload($card, $campaign, 'tok_chargeDeclined');

    $this->postJson('/api/donations', $payload)->assertUnprocessable();
    $this->postJson('/api/donations', $payload)->assertUnprocessable();

    // Stripe replays the stored decline rather than creating a second intent.
    expect(StripeFaker::charges())->toBeEmpty();
    expect(count(app(Giftwell\StripeFaker\StripeFakerClient::class)->paymentIntents->search([
        'query' => "metadata['card_id']:'{$card->id}'",
    ])->data))->toBe(1);
});
