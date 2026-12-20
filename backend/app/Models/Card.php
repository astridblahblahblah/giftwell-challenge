<?php

namespace App\Models;

use App\Enums\CardDesign;
use Database\Factories\CardFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Card extends Model
{
    /** @use HasFactory<CardFactory> */
    use HasFactory;

    protected $guarded = [];

    /**
     * The share token is the key to the card's public link. Card ids are guessable, and
     * the id-based endpoints are open, so the token must never appear in their responses.
     *
     * @var list<string>
     */
    protected $hidden = ['share_token'];

    protected static function booted(): void
    {
        static::creating(function (Card $card) {
            $card->share_token ??= Str::random(40);
        });
    }

    /**
     * Where the recipient (or anyone they share it with) can see the card.
     */
    public function shareUrl(): string
    {
        return rtrim((string) config('app.frontend_url'), '/').'/cards/'.$this->share_token;
    }

    protected function casts(): array
    {
        return [
            'design' => CardDesign::class,
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Donation, $this>
     */
    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }
}
