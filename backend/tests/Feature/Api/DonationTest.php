<?php

use App\Mail\GiftCardMail;
use App\Models\Campaign;
use App\Models\Card;
use App\Models\Donation;
use Giftwell\StripeFaker\StripeFaker;
use Illuminate\Support\Facades\Mail;

it('charges the donor, records the donation and sends the card', function () {
    Mail::fake();
    $card = Card::factory()->create();
    $campaign = Campaign::factory()->create();

    $this->postJson('/api/donations', [
        'card_id' => $card->id,
        'campaign_id' => $campaign->id,
        'amount' => 50,
        'tip_amount' => 5,
        'total' => 55,
        'donor_name' => 'Alex Chen',
        'donor_email' => 'alex@example.com',
        'payment_method' => 'tok_visa',
    ])
        ->assertCreated()
        ->assertJsonPath('status', 'paid');

    StripeFaker::assertChargedTimes(1);
    expect(StripeFaker::charges()[0]->amount)->toBe(5500)
        ->and(Donation::sole()->card_id)->toBe($card->id)
        ->and($card->fresh()?->sent_at)->not->toBeNull();
    Mail::assertSent(GiftCardMail::class, fn (GiftCardMail $mail) => $mail->hasTo($card->recipient_email));
});
