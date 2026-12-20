<?php

use App\Mail\GiftCardMail;
use App\Models\Campaign;
use App\Models\Card;
use App\Models\Donation;

// Ticket 3: "Let recipients view their card online."

function paidCard(array $attributes = []): Card
{
    $card = Card::factory()->create($attributes + ['sent_at' => now()]);
    $donation = Donation::factory()->create(['card_id' => $card->id, 'campaign_id' => Campaign::factory()]);
    $card->update(['donation_id' => $donation->id]);

    return $card->fresh() ?? $card;
}

it('gives every card an unguessable share token', function () {
    $a = Card::factory()->create();
    $b = Card::factory()->create();

    expect($a->share_token)->toHaveLength(40)
        ->and($a->share_token)->not->toBe($b->share_token);
});

it('shows a paid card by its share link', function () {
    $card = paidCard(['recipient_name' => 'Maya', 'message' => 'Happy birthday!']);

    $this->getJson("/api/shared-cards/{$card->share_token}")
        ->assertOk()
        ->assertJsonPath('recipient_name', 'Maya')
        ->assertJsonPath('message', 'Happy birthday!')
        ->assertJsonPath('campaign.title', $card->donation?->campaign?->title);
});

it('shows only what is on the card: no emails, amounts or ids', function () {
    $card = paidCard();

    $json = $this->getJson("/api/shared-cards/{$card->share_token}")->assertOk()->json();

    expect(array_keys($json))->toEqualCanonicalizing(['recipient_name', 'sender_name', 'design', 'message', 'sent_at', 'campaign'])
        ->and(json_encode($json))->not->toContain($card->recipient_email)
        ->not->toContain('donor_email')
        ->not->toContain('amount');
});

it('does not show a card that has not been paid for', function () {
    $card = Card::factory()->create();

    $this->getJson("/api/shared-cards/{$card->share_token}")->assertNotFound();
});

it('does not show anything for an unknown token', function () {
    $this->getJson('/api/shared-cards/'.str_repeat('a', 40))->assertNotFound();
});

it('keeps the share token out of the id-based card endpoints', function () {
    $card = paidCard();

    $this->getJson("/api/cards/{$card->id}")->assertOk()->assertJsonMissingPath('share_token');
});

it('links to the card from the email', function () {
    config(['app.frontend_url' => 'https://giftwell.test']);
    $card = paidCard();

    $mail = new GiftCardMail($card, $card->donation ?? Donation::factory()->create());

    $mail->assertSeeInHtml("https://giftwell.test/cards/{$card->share_token}");
    $mail->assertSeeInText("https://giftwell.test/cards/{$card->share_token}");
});

it('escapes HTML in the message in the email', function () {
    $card = paidCard(['message' => '<a href="https://evil.test">Click me</a>']);

    $mail = new GiftCardMail($card, $card->donation ?? Donation::factory()->create());

    $mail->assertDontSeeInHtml('<a href="https://evil.test">', false);
    $mail->assertSeeInHtml('&lt;a href=', false);
});
