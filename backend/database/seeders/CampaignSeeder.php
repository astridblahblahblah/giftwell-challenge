<?php

namespace Database\Seeders;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\Organisation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CampaignSeeder extends Seeder
{
    private const ACCENT_COLOURS = [
        '#2f6f4f', '#c2410c', '#1d4ed8', '#9d174d', '#0f766e',
        '#7c3aed', '#b45309', '#15803d', '#be123c', '#0369a1',
    ];

    public function run(): void
    {
        /** @var array<string, list<array{0: string, 1: string, 2: int, 3: bool}>> $catalogue */
        $catalogue = require __DIR__.'/data/campaigns.php';

        $colourIndex = 0;

        foreach ($catalogue as $organisationName => $campaigns) {
            $organisation = Organisation::create([
                'name' => $organisationName,
                'slug' => Str::slug($organisationName),
            ]);

            foreach ($campaigns as [$title, $summary, $goal, $active]) {
                Campaign::create([
                    'organisation_id' => $organisation->id,
                    'slug' => Str::slug($title),
                    'title' => $title,
                    'summary' => $summary,
                    'goal_amount' => $goal,
                    'status' => $active ? CampaignStatus::Active : CampaignStatus::Closed,
                    'accent_colour' => self::ACCENT_COLOURS[$colourIndex++ % count(self::ACCENT_COLOURS)],
                ]);
            }
        }
    }
}
