<?php

namespace App\Models;

use App\Enums\DonationStatus;
use App\Jobs\SendGiftCard;
use Database\Factories\DonationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * @property DonationStatus $status
 */
class Donation extends Model
{
    /** @use HasFactory<DonationFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'tip_amount' => 'float',
            'total' => 'float',
            'status' => DonationStatus::class,
        ];
    }

    /**
     * Record that Stripe took the payment, link the card to it and queue the card email.
     * Safe to call more than once for the same payment (checkout and webhook both do).
     */
    public function markPaid(string $paymentIntentId): void
    {
        DB::transaction(function () use ($paymentIntentId) {
            $this->update([
                'status' => DonationStatus::Paid,
                'stripe_payment_intent_id' => $paymentIntentId,
            ]);

            $this->card?->update(['donation_id' => $this->id]);
        });

        if ($this->card !== null) {
            SendGiftCard::dispatch($this->card);
        }
    }

    /**
     * @return BelongsTo<Campaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * @return BelongsTo<Card, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
