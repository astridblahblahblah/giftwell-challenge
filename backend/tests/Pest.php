<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', '../packages/stripe-faker/tests');

/**
 * A valid checkout request body for the donations endpoint.
 *
 * @return array<string, mixed>
 */
function checkoutPayload(App\Models\Card $card, App\Models\Campaign $campaign, string $method = 'tok_visa'): array
{
    return [
        'card_id' => $card->id,
        'campaign_id' => $campaign->id,
        'amount' => 50,
        'tip_amount' => 5,
        'total' => 55,
        'donor_name' => 'Alex Chen',
        'donor_email' => 'alex@example.com',
        'payment_method' => $method,
    ];
}
