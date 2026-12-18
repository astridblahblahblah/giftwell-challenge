<?php

namespace Giftwell\StripeFaker;

use Giftwell\StripeFaker\Exception\SignatureVerificationException;
use JsonException;
use UnexpectedValueException;

/**
 * Mirrors \Stripe\Webhook.
 */
final class Webhook
{
    public const DEFAULT_TOLERANCE = 300;

    /**
     * Verify a webhook's signature and build the event it carries.
     *
     * @throws SignatureVerificationException when the signature is missing, wrong or too old
     * @throws UnexpectedValueException when the payload is not a valid event
     */
    public static function constructEvent(
        string $payload,
        string $sigHeader,
        string $secret,
        int $tolerance = self::DEFAULT_TOLERANCE,
    ): Event {
        WebhookSignature::verifyHeader($payload, $sigHeader, $secret, $tolerance);

        try {
            $data = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new UnexpectedValueException('Invalid payload: '.$e->getMessage(), 0, $e);
        }

        if (! is_array($data)) {
            throw new UnexpectedValueException('Invalid payload: expected a JSON object.');
        }

        return Event::fromArray($data);
    }
}
