<?php

namespace App\Http\Controllers\Api;

use App\Enums\DonationStatus;
use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\Donation;
use Giftwell\StripeFaker\Exception\ApiConnectionException;
use Giftwell\StripeFaker\Exception\ApiErrorException;
use Giftwell\StripeFaker\Exception\CardException;
use Giftwell\StripeFaker\Exception\IdempotencyException;
use Giftwell\StripeFaker\PaymentIntent;
use Giftwell\StripeFaker\StripeFakerClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DonationController extends Controller
{
    /** Longer than the slowest Stripe call we expect, so the lock outlives the request it guards. */
    private const CHECKOUT_LOCK_SECONDS = 30;

    public function __construct(
        private readonly StripeFakerClient $stripe,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'card_id' => ['required', 'integer', 'exists:cards,id'],
            'campaign_id' => ['required', 'integer', 'exists:campaigns,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'tip_amount' => ['required', 'numeric', 'min:0'],
            'total' => ['required', 'numeric', 'min:0'],
            'donor_name' => ['required', 'string', 'max:100'],
            'donor_email' => ['required', 'email', 'max:255'],
            'payment_method' => ['required', 'string'],
        ]);

        $card = Card::findOrFail($request->integer('card_id'));

        // One checkout per card at a time: a second click or a retry can't race the
        // first one to Stripe.
        $lock = Cache::lock("checkout:card:{$card->id}", self::CHECKOUT_LOCK_SECONDS);

        if (! $lock->get()) {
            return $this->paymentInProgress();
        }

        try {
            return $this->checkout($request, $card);
        } finally {
            $lock->release();
        }
    }

    private function checkout(Request $request, Card $card): JsonResponse
    {
        $paid = Donation::query()
            ->where('card_id', $card->id)
            ->where('status', DonationStatus::Paid)
            ->first();

        if ($paid !== null) {
            return $this->alreadyPaid($request, $paid);
        }

        // Record the donation before charging, so a charge is never left without one.
        // Earlier attempts for this card (declined, or interrupted) reuse the same row.
        $donation = Donation::query()
            ->where('card_id', $card->id)
            ->latest('id')
            ->first() ?? new Donation;

        // An interrupted earlier attempt may have gone through. Check before charging
        // again, especially as the donor may now be using another payment method.
        if ($donation->exists && $this->settleFromStripe($donation)) {
            return response()->json($donation->fresh(), 201);
        }

        $donation->fill($request->except('payment_method') + [
            'status' => DonationStatus::Pending,
            'stripe_payment_intent_id' => null,
        ])->save();

        $params = [
            'amount' => (int) ($request->input('total') * 100),
            'currency' => 'aud',
            'payment_method' => $request->payment_method,
            'confirm' => true,
            'metadata' => [
                'card_id' => $card->id,
                'campaign_id' => $request->input('campaign_id'),
                'donation_id' => $donation->id,
            ],
        ];

        try {
            $intent = $this->charge($params);
        } catch (CardException $e) {
            $donation->update(['status' => DonationStatus::Failed]);

            return response()->json(['message' => 'Your card was declined.'], 422);
        } catch (IdempotencyException $e) {
            return $this->paymentInProgress();
        } catch (ApiConnectionException $e) {
            // We can't tell whether Stripe took the payment. The donation stays pending
            // and the payment_intent webhook settles it either way.
            Log::warning('Stripe outcome unknown; donation left pending', ['donation_id' => $donation->id]);

            return response()->json($donation->fresh(), 202);
        } catch (ApiErrorException $e) {
            // Stripe failed before charging, so the donor can safely try again.
            $donation->update(['status' => DonationStatus::Failed]);
            report($e);

            return response()->json([
                'message' => 'We couldn’t reach our payment provider, and you haven’t been charged. Please try again.',
            ], 502);
        }

        $donation->markPaid($intent->id);

        return response()->json($donation->fresh(), 201);
    }

    /**
     * Create the payment intent. If the connection drops, retry once with the same
     * idempotency key: Stripe returns the original result rather than charging again.
     *
     * @param  array<string, mixed>  $params
     */
    private function charge(array $params): PaymentIntent
    {
        $opts = ['idempotency_key' => $this->idempotencyKey($params)];

        try {
            return $this->stripe->paymentIntents->create($params, $opts);
        } catch (ApiConnectionException $e) {
            return $this->stripe->paymentIntents->create($params, $opts);
        }
    }

    /**
     * If Stripe already has a successful payment for this donation, record it.
     *
     * Note: real Stripe's search index can lag by up to a minute; the webhook covers
     * anything this misses.
     */
    private function settleFromStripe(Donation $donation): bool
    {
        $found = $this->stripe->paymentIntents->search([
            'query' => "metadata['donation_id']:'{$donation->id}' AND status:'succeeded'",
            'limit' => 1,
        ])->data[0] ?? null;

        if ($found === null) {
            return false;
        }

        $donation->markPaid($found->id);

        return true;
    }

    /**
     * The same attempt (card, amount, payment method) always gets the same key, so Stripe
     * charges it at most once however many times it's sent. Changing any of those, for
     * example trying another payment method after a decline, makes a new attempt.
     *
     * @param  array<string, mixed>  $params
     */
    private function idempotencyKey(array $params): string
    {
        return 'giftwell-donation-'.hash('sha256', (string) json_encode($params));
    }

    /**
     * A card is only paid for once. If the same donor asks again (a retry after an
     * error, or a second tab), show them the donation they already made.
     */
    private function alreadyPaid(Request $request, Donation $donation): JsonResponse
    {
        if (strcasecmp($donation->donor_email, (string) $request->input('donor_email')) === 0) {
            return response()->json($donation);
        }

        return response()->json(['message' => 'This card has already been paid for.'], 409);
    }

    private function paymentInProgress(): JsonResponse
    {
        return response()->json([
            'message' => 'Your payment is already being processed. Please wait a moment before trying again.',
        ], 409);
    }
}
