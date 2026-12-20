<?php

namespace App\Http\Controllers\Api;

use App\Enums\DonationStatus;
use App\Http\Controllers\Controller;
use App\Mail\GiftCardMail;
use App\Models\Card;
use App\Models\Donation;
use Giftwell\StripeFaker\Exception\CardException;
use Giftwell\StripeFaker\Exception\IdempotencyException;
use Giftwell\StripeFaker\StripeFakerClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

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

        $params = [
            'amount' => (int) ($request->input('total') * 100),
            'currency' => 'aud',
            'payment_method' => $request->payment_method,
            'confirm' => true,
            'metadata' => [
                'card_id' => $card->id,
                'campaign_id' => $request->input('campaign_id'),
            ],
        ];

        try {
            $intent = $this->stripe->paymentIntents->create($params, [
                'idempotency_key' => $this->idempotencyKey($params),
            ]);
        } catch (CardException $e) {
            return response()->json(['message' => 'Your card was declined.'], 422);
        } catch (IdempotencyException $e) {
            return $this->paymentInProgress();
        }

        $donation = Donation::firstOrCreate(
            ['stripe_payment_intent_id' => $intent->id],
            $request->except('payment_method') + ['status' => 'paid'],
        );

        $card->update([
            'donation_id' => $donation->id,
            'sent_at' => now(),
        ]);

        Mail::to($card->recipient_email)->send(new GiftCardMail($card, $donation));

        return response()->json($donation, 201);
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
