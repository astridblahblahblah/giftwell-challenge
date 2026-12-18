<?php

namespace Database\Seeders;

use App\Models\Campaign;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (Campaign::query()->exists()) {
            $this->command->warn('Database already seeded. Run `php artisan migrate:fresh --seed` to start again.');

            return;
        }

        $this->call([
            CampaignSeeder::class,
            DonationSeeder::class,
        ]);
    }
}
