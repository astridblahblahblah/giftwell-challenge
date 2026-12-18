<?php

use App\Models\Card;

it('validates a new card', function () {
    $this->postJson('/api/cards', ['design' => 'glitter'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['recipient_name', 'recipient_email', 'design', 'message', 'sender_name']);
});

it('creates a card', function () {
    $this->postJson('/api/cards', [
        'recipient_name' => 'Priya',
        'recipient_email' => 'priya@example.com',
        'design' => 'botanical',
        'message' => 'Happy birthday!',
        'sender_name' => 'Tom',
    ])
        ->assertCreated()
        ->assertJsonPath('recipient_name', 'Priya');

    expect(Card::count())->toBe(1);
});
