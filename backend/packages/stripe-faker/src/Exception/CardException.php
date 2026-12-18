<?php

namespace Giftwell\StripeFaker\Exception;

/**
 * The card was declined. Nothing was charged.
 */
class CardException extends ApiErrorException
{
    public function __construct(
        string $message,
        private readonly string $declineCode,
        private readonly ?string $paymentIntentId = null,
    ) {
        parent::__construct($message, 402, 'card_declined');
    }

    public function getDeclineCode(): string
    {
        return $this->declineCode;
    }

    public function getPaymentIntentId(): ?string
    {
        return $this->paymentIntentId;
    }
}
