<?php

namespace Database\Factories;

use App\Enums\CardDesign;
use App\Models\Card;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Card>
 */
class CardFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'recipient_name' => fake()->firstName(),
            'recipient_email' => fake()->unique()->safeEmail(),
            'design' => fake()->randomElement(CardDesign::cases()),
            'message' => fake()->sentences(2, true),
            'sender_name' => fake()->firstName(),
            'sender_email' => fake()->optional()->safeEmail(),
        ];
    }
}
