<?php

namespace App\Http\Controllers\Api;

use App\Enums\DonationStatus;
use App\Http\Controllers\Controller;
use App\Models\Card;
use Illuminate\Http\JsonResponse;

/**
 * The public view of a card, reached from the link in the card email.
 *
 * Anyone with the link can see it, so it returns only what the card itself shows:
 * no email addresses, no amounts, no ids.
 */
class SharedCardController extends Controller
{
    public function __invoke(string $token): JsonResponse
    {
        $card = Card::query()
            ->where('share_token', $token)
            ->with('donation.campaign.organisation')
            ->first();

        $donation = $card?->donation;
        $campaign = $donation?->campaign;

        // Only cards that were paid for exist as far as the public is concerned.
        if ($card === null || $campaign === null || $donation->status !== DonationStatus::Paid) {
            abort(404);
        }

        return response()->json([
            'recipient_name' => $card->recipient_name,
            'sender_name' => $card->sender_name,
            'design' => $card->design,
            'message' => $card->message,
            'sent_at' => $card->sent_at,
            'campaign' => [
                'slug' => $campaign->slug,
                'title' => $campaign->title,
                'summary' => $campaign->summary,
                'organisation_name' => $campaign->organisation_name,
                'accent_colour' => $campaign->accent_colour,
            ],
        ]);
    }
}
