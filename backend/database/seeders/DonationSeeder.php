<?php

namespace Database\Seeders;

use App\Enums\CardDesign;
use App\Enums\DonationStatus;
use Carbon\CarbonImmutable;
use Faker\Factory as FakerFactory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Generates historical donations and the cards that went with some of them.
 *
 * Uses a fixed Faker seed so every environment gets the same data set.
 */
class DonationSeeder extends Seeder
{
    private const DONATION_COUNT = 15_000;

    private const CARD_COUNT = 200;

    private const LINKED_CARD_COUNT = 170;

    private const CHUNK_SIZE = 1_000;

    private const PRESET_AMOUNTS = [10, 25, 50, 100];

    private const TIP_PERCENTAGES = [0, 5, 10, 10, 10, 15];

    private Generator $faker;

    private CarbonImmutable $now;

    public function run(): void
    {
        $this->faker = FakerFactory::create('en_AU');
        $this->faker->seed(20261005);
        $this->now = CarbonImmutable::now();

        $campaignIds = DB::table('campaigns')->orderBy('id')->pluck('id')->all();
        $weights = $this->campaignWeights(count($campaignIds));

        $rows = [];

        for ($i = 0; $i < self::DONATION_COUNT; $i++) {
            $rows[] = $this->donationRow($this->pickWeighted($campaignIds, $weights));

            if (count($rows) === self::CHUNK_SIZE) {
                DB::table('donations')->insert($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            DB::table('donations')->insert($rows);
        }

        $this->seedCards();
    }

    /**
     * @return array<string, mixed>
     */
    private function donationRow(int $campaignId): array
    {
        $amount = $this->faker->boolean(88)
            ? (float) $this->faker->randomElement(self::PRESET_AMOUNTS)
            : $this->faker->randomFloat(2, 5, 500);

        $tipPercentage = $this->faker->randomElement(self::TIP_PERCENTAGES);
        $tip = round($amount * $tipPercentage / 100, 2);

        $roll = $this->faker->numberBetween(1, 100);
        $status = match (true) {
            $roll <= 85 => DonationStatus::Paid,
            $roll <= 95 => DonationStatus::Failed,
            default => DonationStatus::Pending,
        };

        $createdAt = $this->now->subMinutes($this->faker->numberBetween(10, 60 * 24 * 120));

        return [
            'campaign_id' => $campaignId,
            'card_id' => null,
            'donor_name' => $this->faker->firstName().' '.$this->faker->lastName(),
            'donor_email' => $this->faker->safeEmail(),
            'amount' => $amount,
            'tip_amount' => $tip,
            'total' => round($amount + $tip, 2),
            'currency' => 'AUD',
            'status' => $status->value,
            'stripe_payment_intent_id' => $status === DonationStatus::Paid
                ? 'pi_'.$this->faker->regexify('[A-Za-z0-9]{24}')
                : null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }

    private function seedCards(): void
    {
        $donations = DB::table('donations')
            ->where('status', DonationStatus::Paid->value)
            ->inRandomOrder($this->faker->numberBetween(1, 1_000))
            ->limit(self::LINKED_CARD_COUNT)
            ->get(['id', 'donor_name', 'donor_email', 'created_at']);

        for ($i = 0; $i < self::CARD_COUNT; $i++) {
            $donation = $donations[$i] ?? null;
            $createdAt = $donation->created_at ?? $this->now->subDays($this->faker->numberBetween(0, 30));

            $cardId = DB::table('cards')->insertGetId([
                'share_token' => Str::random(40),
                'recipient_name' => $this->faker->firstName(),
                'recipient_email' => $this->faker->safeEmail(),
                'design' => $this->faker->randomElement(CardDesign::cases())->value,
                'message' => $this->faker->randomElement($this->messages()),
                'sender_name' => $donation !== null ? Str::before($donation->donor_name, ' ') : $this->faker->firstName(),
                'sender_email' => $donation->donor_email ?? null,
                'donation_id' => $donation->id ?? null,
                'sent_at' => $donation !== null ? $createdAt : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            if ($donation !== null) {
                DB::table('donations')->where('id', $donation->id)->update(['card_id' => $cardId]);
            }
        }
    }

    /**
     * A long-tailed distribution so a handful of campaigns raise most of the money.
     *
     * @return list<float>
     */
    private function campaignWeights(int $count): array
    {
        $weights = [];

        for ($i = 0; $i < $count; $i++) {
            $weights[] = 1 / (1 + ($i * 7 % $count) * 0.15);
        }

        return $weights;
    }

    /**
     * @param  list<int>  $items
     * @param  list<float>  $weights
     */
    private function pickWeighted(array $items, array $weights): int
    {
        $target = $this->faker->randomFloat(6, 0, array_sum($weights));

        foreach ($items as $index => $item) {
            $target -= $weights[$index];

            if ($target <= 0) {
                return $item;
            }
        }

        return $items[array_key_last($items)];
    }

    /**
     * @return list<string>
     */
    private function messages(): array
    {
        return [
            "Happy birthday! I know how much you care about this, so I gave in your name.\nLove you heaps.",
            'Congratulations on the new job. Thought this was a better present than another mug!',
            'Merry Christmas! Instead of stuff, I chipped in for something we both believe in.',
            'Thank you for everything this year. You inspire me.',
            "Happy anniversary to my favourite person.\nHere's to the next one.",
            'Thinking of you. I made a donation in your honour.',
            'For the best teacher my kids ever had. Thank you!',
            'Get well soon. Something good happened today because of you.',
        ];
    }
}
