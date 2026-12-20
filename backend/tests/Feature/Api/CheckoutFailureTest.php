<?php

use App\Enums\DonationStatus;
use App\Jobs\SendGiftCard;
use App\Mail\GiftCardMail;
use App\Models\Campaign;
use App\Models\Card;
use App\Models\Donation;
use Giftwell\StripeFaker\StripeFaker;
use Giftwell\StripeFaker\StripeFakerClient;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;

// Ticket 2: "I was charged but the card never arrived", and the email provider outage.

beforeEach(function () {
    Sleep::fake();
});

/** Every charge Stripe made should have a paid donation pointing at it. */
function expectEveryChargeRecorded(): void
{
    foreach (StripeFaker::charges() as $charge) {
        expect(Donation::where('stripe_payment_intent_id', $charge->id)->value('status'))
            ->toBe(DonationStatus::Paid, "Charge {$charge->id} has no paid donation");
    }
}

/** Point the mailer at a port nothing listens on, like an SMTP outage. */
function breakMailer(): void
{
    config([
        'mail.default' => 'smtp',
        'mail.mailers.smtp.host' => '127.0.0.1',
        'mail.mailers.smtp.port' => 1,
        'mail.mailers.smtp.timeout' => 1,
    ]);
}

/** Use a real queue, as in production, rather than running jobs inline. */
function useDatabaseQueue(): void
{
    config(['queue.default' => 'database']);
}

describe('connection to Stripe drops after the charge', function () {
    it('records the donation', function () {
        Mail::fake();
        $card = Card::factory()->create();

        $this->postJson('/api/donations', checkoutPayload($card, Campaign::factory()->create(), 'tok_timeout_after_charge'))
            ->assertCreated()
            ->assertJsonPath('status', 'paid');

        StripeFaker::assertChargedTimes(1);
        expectEveryChargeRecorded();
        Mail::assertSent(GiftCardMail::class);
    });

    it('does not charge again when the donor retries with another payment method', function () {
        Mail::fake();
        $card = Card::factory()->create();
        $campaign = Campaign::factory()->create();

        // Simulate a checkout that died after Stripe charged: pending donation, charge in Stripe.
        $donation = Donation::factory()->pending()->create(['card_id' => $card->id, 'campaign_id' => $campaign->id]);
        app(StripeFakerClient::class)->paymentIntents->create([
            'amount' => 5500, 'currency' => 'aud', 'payment_method' => 'tok_visa', 'confirm' => true,
            'metadata' => ['card_id' => $card->id, 'donation_id' => $donation->id],
        ]);

        $this->postJson('/api/donations', checkoutPayload($card, $campaign, 'tok_slow'))->assertCreated();

        StripeFaker::assertChargedTimes(1);
        expect($donation->fresh()?->status)->toBe(DonationStatus::Paid);
    });
});

it('tells the donor they were not charged when Stripe errors before charging', function () {
    $card = Card::factory()->create();

    $this->postJson('/api/donations', checkoutPayload($card, Campaign::factory()->create(), 'tok_server_error'))
        ->assertStatus(502)
        ->assertJsonPath('message', fn (string $message) => str_contains($message, 'haven’t been charged'));

    StripeFaker::assertChargedTimes(0);
    expect(Donation::sole()->status)->toBe(DonationStatus::Failed);
});

describe('email provider outage', function () {
    it('does not fail a paid checkout', function () {
        breakMailer();
        useDatabaseQueue();
        $card = Card::factory()->create();

        $this->postJson('/api/donations', checkoutPayload($card, Campaign::factory()->create()))
            ->assertCreated()
            ->assertJsonPath('status', 'paid');

        StripeFaker::assertChargedTimes(1);
        expectEveryChargeRecorded();
    });

    it('does not charge again when the donor retries', function () {
        breakMailer();
        useDatabaseQueue();
        $card = Card::factory()->create();
        $payload = checkoutPayload($card, Campaign::factory()->create());

        $this->postJson('/api/donations', $payload);
        $this->postJson('/api/donations', $payload);

        StripeFaker::assertChargedTimes(1);
    });

    it('queues the card email instead of sending it during checkout', function () {
        Queue::fake();
        $card = Card::factory()->create();

        $this->postJson('/api/donations', checkoutPayload($card, Campaign::factory()->create()))->assertCreated();

        Queue::assertPushed(SendGiftCard::class, fn (SendGiftCard $job) => $job->card->is($card));
        expect($card->fresh()?->sent_at)->toBeNull();
    });
});

describe('SendGiftCard job', function () {
    it('leaves the card unsent when the email fails, so it is retried', function () {
        breakMailer();
        $donation = Donation::factory()->create();
        $card = $donation->card;
        $card?->update(['donation_id' => $donation->id]);

        expect(fn () => (new SendGiftCard($card))->handle())->toThrow(Exception::class);
        expect($card?->fresh()?->sent_at)->toBeNull();
    });

    it('sends the card once and marks it sent', function () {
        Mail::fake();
        $donation = Donation::factory()->create();
        $card = $donation->card;
        $card?->update(['donation_id' => $donation->id]);

        (new SendGiftCard($card))->handle();
        (new SendGiftCard($card))->handle();

        Mail::assertSentCount(1);
        expect($card?->fresh()?->sent_at)->not->toBeNull();
    });

    it('keeps retrying for long enough to outlast a provider outage', function () {
        $job = new SendGiftCard(Card::factory()->create());

        expect($job->retryUntil()->getTimestamp())->toBeGreaterThanOrEqual(now()->addDay()->getTimestamp());
    });
});
