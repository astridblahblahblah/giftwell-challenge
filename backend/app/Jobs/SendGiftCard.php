<?php

namespace App\Jobs;

use App\Mail\GiftCardMail;
use App\Models\Card;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Emails a paid-for card to its recipient, once.
 *
 * Runs on the queue so a slow or failing email provider never affects checkout:
 * the donor has paid by the time this runs, and an outage only delays the card.
 */
class SendGiftCard implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** Retry over a long window so the card still goes out after a provider outage. */
    private const RETRY_FOR_HOURS = 48;

    public function __construct(public Card $card) {}

    public function uniqueId(): string
    {
        return (string) $this->card->id;
    }

    /**
     * Takes precedence over the worker's --tries.
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addHours(self::RETRY_FOR_HOURS);
    }

    /**
     * Seconds to wait between attempts; the last value repeats.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 120, 600, 1800, 3600];
    }

    public function handle(): void
    {
        $card = $this->card->fresh(['donation']);

        if ($card === null || $card->sent_at !== null || $card->donation === null) {
            return;
        }

        Mail::to($card->recipient_email)->send(new GiftCardMail($card, $card->donation));

        $card->update(['sent_at' => now()]);
    }
}
