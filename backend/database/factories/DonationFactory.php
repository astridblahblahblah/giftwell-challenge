<?php

namespace Database\Factories;

use App\Enums\DonationStatus;
use App\Models\Campaign;
use App\Models\Card;
use App\Models\Donation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donation>
 */
class DonationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->randomElement([10, 25, 50, 100]);
        $tip = round($amount * 0.1, 2);

        return [
            'campaign_id' => Campaign::factory(),
            'card_id' => Card::factory(),
            'donor_name' => fake()->name(),
            'donor_email' => fake()->safeEmail(),
            'amount' => $amount,
            'tip_amount' => $tip,
            'total' => $amount + $tip,
            'currency' => 'AUD',
            'status' => DonationStatus::Paid,
            'stripe_payment_intent_id' => 'pi_'.fake()->regexify('[A-Za-z0-9]{24}'),
        ];
    }

    public function failed(): static
    {
        return $this->state([
            'status' => DonationStatus::Failed,
            'stripe_payment_intent_id' => null,
        ]);
    }

    public function pending(): static
    {
        return $this->state([
            'status' => DonationStatus::Pending,
            'stripe_payment_intent_id' => null,
        ]);
    }
}
