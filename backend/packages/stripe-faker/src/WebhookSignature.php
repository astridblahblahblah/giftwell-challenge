<?php

namespace Giftwell\StripeFaker;

use Giftwell\StripeFaker\Exception\SignatureVerificationException;

/**
 * Signs and verifies the `Stripe-Signature` header, mirroring
 * \Stripe\WebhookSignature.
 */
final class WebhookSignature
{
    public const EXPECTED_SCHEME = 'v1';

    public static function header(string $payload, string $secret, int $timestamp): string
    {
        return sprintf('t=%d,%s=%s', $timestamp, self::EXPECTED_SCHEME, self::compute($payload, $secret, $timestamp));
    }

    /**
     * @throws SignatureVerificationException
     */
    public static function verifyHeader(string $payload, string $header, string $secret, int $tolerance): void
    {
        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $item) {
            [$key, $value] = array_pad(explode('=', trim($item), 2), 2, '');

            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === self::EXPECTED_SCHEME && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === []) {
            throw new SignatureVerificationException('Unable to extract timestamp and signatures from header', $header);
        }

        $expected = self::compute($payload, $secret, $timestamp);

        $matched = array_filter($signatures, fn (string $signature): bool => hash_equals($expected, $signature));

        if ($matched === []) {
            throw new SignatureVerificationException('No signatures found matching the expected signature for payload', $header);
        }

        if ($tolerance > 0 && abs(time() - $timestamp) > $tolerance) {
            throw new SignatureVerificationException('Timestamp outside the tolerance zone', $header);
        }
    }

    private static function compute(string $payload, string $secret, int $timestamp): string
    {
        return hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
    }
}
