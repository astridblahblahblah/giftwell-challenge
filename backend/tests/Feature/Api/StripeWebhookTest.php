<?php

use App\Enums\DonationStatus;
use App\Mail\GiftCardMail;
use App\Models\Card;
use App\Models\Donation;
use Giftwell\StripeFaker\Event;
use Giftwell\StripeFaker\PaymentIntent;
use Giftwell\StripeFaker\WebhookSignature;
use Illuminate\Support\Facades\Mail;

/**
 * POST a payment_intent event to the webhook, signed the way Stripe signs it.
 *
 * @param  array<string, string>  $metadata
 */
function deliverPaymentIntentEvent(string $type, string $intentId, array $metadata, ?string $secret = null): Illuminate\Testing\TestResponse
{
    $intent = new PaymentIntent(
        id: $intentId,
        amount: 5500,
        currency: 'aud',
        status: $type === Event::PAYMENT_INTENT_SUCCEEDED ? 'succeeded' : 'requires_payment_method',
        payment_method: 'tok_visa',
        metadata: $metadata,
        created: now()->getTimestamp(),
    );
    $payload = (string) json_encode((new Event('evt_test', $type, ['object' => $intent->toArray()], now()->getTimestamp()))->toArray());
    $signature = WebhookSignature::header($payload, $secret ?? (string) config('stripe-faker.webhook_secret'), now()->getTimestamp());

    return test()->call('POST', '/api/webhooks/stripe', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => $signature,
    ], $payload);
}

function pendingDonationWithCard(): Donation
{
    $card = Card::factory()->create();

    return Donation::factory()->pending()->create(['card_id' => $card->id]);
}

it('settles a pending donation when Stripe reports the payment succeeded', function () {
    Mail::fake();
    $donation = pendingDonationWithCard();

    deliverPaymentIntentEvent(Event::PAYMENT_INTENT_SUCCEEDED, 'pi_recovered', ['donation_id' => (string) $donation->id])
        ->assertOk();

    expect($donation->fresh())
        ->status->toBe(DonationStatus::Paid)
        ->stripe_payment_intent_id->toBe('pi_recovered')
        ->and($donation->card?->fresh()?->donation_id)->toBe($donation->id);
    Mail::assertSent(GiftCardMail::class);
});

it('ignores a repeat of an event it has already handled', function () {
    Mail::fake();
    $donation = pendingDonationWithCard();
    $metadata = ['donation_id' => (string) $donation->id];

    deliverPaymentIntentEvent(Event::PAYMENT_INTENT_SUCCEEDED, 'pi_once', $metadata)->assertOk();
    deliverPaymentIntentEvent(Event::PAYMENT_INTENT_SUCCEEDED, 'pi_once', $metadata)->assertOk();

    Mail::assertSentCount(1);
});

it('does not overwrite a paid donation with a second charge', function () {
    $donation = Donation::factory()->create(['stripe_payment_intent_id' => 'pi_first']);

    deliverPaymentIntentEvent(Event::PAYMENT_INTENT_SUCCEEDED, 'pi_second', ['donation_id' => (string) $donation->id])
        ->assertOk();

    expect($donation->fresh()?->stripe_payment_intent_id)->toBe('pi_first');
});

it('marks a pending donation failed when Stripe reports the payment failed', function () {
    $donation = pendingDonationWithCard();

    deliverPaymentIntentEvent(Event::PAYMENT_INTENT_PAYMENT_FAILED, 'pi_failed', ['donation_id' => (string) $donation->id])
        ->assertOk();

    expect($donation->fresh()?->status)->toBe(DonationStatus::Failed);
});

it('rejects events that are not signed by Stripe', function () {
    $donation = pendingDonationWithCard();

    deliverPaymentIntentEvent(Event::PAYMENT_INTENT_SUCCEEDED, 'pi_forged', ['donation_id' => (string) $donation->id], 'whsec_wrong')
        ->assertBadRequest();

    expect($donation->fresh()?->status)->toBe(DonationStatus::Pending);
});
