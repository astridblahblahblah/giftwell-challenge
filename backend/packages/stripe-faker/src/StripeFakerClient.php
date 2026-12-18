<?php

namespace Giftwell\StripeFaker;

use Giftwell\StripeFaker\Exception\AuthenticationException;
use Giftwell\StripeFaker\Service\PaymentIntentService;

/**
 * Entry point mirroring \Stripe\StripeClient.
 */
final class StripeFakerClient
{
    public function __construct(
        string $apiKey,
        public readonly PaymentIntentService $paymentIntents,
    ) {
        if (! str_starts_with($apiKey, 'sk_test_')) {
            throw new AuthenticationException('Invalid API Key provided. StripeFaker only accepts test keys (sk_test_...).');
        }
    }
}
