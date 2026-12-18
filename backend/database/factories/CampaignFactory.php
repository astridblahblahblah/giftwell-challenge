<?php

namespace Database\Factories;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\Organisation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title(rtrim(fake()->sentence(3), '.')).' Appeal';

        return [
            'organisation_id' => Organisation::factory(),
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'title' => $title,
            'summary' => fake()->paragraph(),
            'goal_amount' => fake()->randomElement([5000, 10000, 25000, 50000, 100000]),
            'status' => CampaignStatus::Active,
            'accent_colour' => fake()->hexColor(),
        ];
    }

    public function closed(): static
    {
        return $this->state(['status' => CampaignStatus::Closed]);
    }
}
