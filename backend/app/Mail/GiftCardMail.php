<?php

namespace App\Mail;

use App\Models\Card;
use App\Models\Donation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class GiftCardMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Card $card,
        public Donation $donation,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->card->sender_name} made a donation in your name",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.gift-card',
            text: 'mail.gift-card-text',
            with: [
                'campaign' => $this->donation->campaign,
                'palette' => $this->card->design->palette(),
            ],
        );
    }
}
