<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\GiftCardMail;
use App\Models\Card;
use App\Models\Donation;
use Giftwell\StripeFaker\Exception\CardException;
use Giftwell\StripeFaker\StripeFakerClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class DonationController extends Controller
{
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

        $card = Card::findOrFail($request->input('card_id'));

        try {
            $intent = $this->stripe->paymentIntents->create([
                'amount' => (int) ($request->input('total') * 100),
                'currency' => 'aud',
                'payment_method' => $request->payment_method,
                'confirm' => true,
                'metadata' => [
                    'card_id' => $card->id,
                    'campaign_id' => $request->input('campaign_id'),
                ],
            ]);
        } catch (CardException $e) {
            return response()->json(['message' => 'Your card was declined.'], 422);
        }

        $donation = Donation::create($request->except('payment_method') + [
            'status' => 'paid',
            'stripe_payment_intent_id' => $intent->id,
        ]);

        $card->update([
            'donation_id' => $donation->id,
            'sent_at' => now(),
        ]);

        Mail::to($card->recipient_email)->send(new GiftCardMail($card, $donation));

        return response()->json($donation, 201);
    }
}
