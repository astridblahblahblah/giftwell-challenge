<?php

namespace App\Http\Controllers\Api;

use App\Enums\DonationStatus;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use Giftwell\StripeFaker\Event;
use Giftwell\StripeFaker\PaymentIntent;
use Giftwell\StripeFaker\Webhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

/**
 * Stripe's record of a payment is the source of truth. This brings donations in line
 * with it when checkout couldn't, for example when the connection dropped after the
 * charge.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                (string) config('stripe-faker.webhook_secret'),
            );
        } catch (UnexpectedValueException $e) { // includes SignatureVerificationException
            return response()->json(['message' => 'Invalid webhook.'], 400);
        }

        Log::info('Stripe webhook received', ['type' => $event->type, 'id' => $event->id]);

        match ($event->type) {
            Event::PAYMENT_INTENT_SUCCEEDED => $this->succeeded($event->paymentIntent()),
            Event::PAYMENT_INTENT_PAYMENT_FAILED => $this->failed($event->paymentIntent()),
            default => null,
        };

        return response()->json(['received' => true]);
    }

    private function succeeded(PaymentIntent $intent): void
    {
        $donation = $this->donationFor($intent);

        if ($donation === null) {
            // A charge we can't match to a donation needs a person to look at it.
            Log::error('Stripe payment has no matching donation', [
                'payment_intent' => $intent->id,
                'metadata' => $intent->metadata,
            ]);

            return;
        }

        if ($donation->status === DonationStatus::Paid) {
            if ($donation->stripe_payment_intent_id !== $intent->id) {
                // Two charges for one donation: flag it for a refund, don't overwrite.
                Log::error('Second Stripe payment for an already paid donation', [
                    'donation_id' => $donation->id,
                    'recorded' => $donation->stripe_payment_intent_id,
                    'payment_intent' => $intent->id,
                ]);
            }

            return;
        }

        $donation->markPaid($intent->id);
    }

    private function failed(PaymentIntent $intent): void
    {
        $donation = $this->donationFor($intent);

        if ($donation?->status === DonationStatus::Pending) {
            $donation->update(['status' => DonationStatus::Failed]);
        }
    }

    private function donationFor(PaymentIntent $intent): ?Donation
    {
        return Donation::where('stripe_payment_intent_id', $intent->id)->first()
            ?? Donation::find($intent->metadata['donation_id'] ?? null);
    }
}
