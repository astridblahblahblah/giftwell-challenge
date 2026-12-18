<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory;

    protected $fillable = [
        'organisation_id',
        'slug',
        'title',
        'summary',
        'goal_amount',
        'status',
        'accent_colour',
    ];

    protected $appends = [
        'total_raised',
        'organisation_name',
    ];

    protected function casts(): array
    {
        return [
            'goal_amount' => 'float',
            'status' => CampaignStatus::class,
        ];
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', CampaignStatus::Active);
    }

    public function getTotalRaisedAttribute()
    {
        return $this->donations()->pluck('amount')->sum();
    }

    public function getOrganisationNameAttribute()
    {
        return $this->organisation->name;
    }
}
