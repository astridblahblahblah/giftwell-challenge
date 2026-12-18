<?php

namespace Giftwell\StripeFaker\Service;

use Giftwell\StripeFaker\Exception\ApiConnectionException;
use Giftwell\StripeFaker\Exception\ApiErrorException;
use Giftwell\StripeFaker\Exception\CardException;
use Giftwell\StripeFaker\Exception\InvalidRequestException;
use Giftwell\StripeFaker\Ledger;
use Giftwell\StripeFaker\PaymentIntent;
use Giftwell\StripeFaker\TestPaymentMethod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

/**
 * Mirrors \Stripe\Service\PaymentIntentService.
 */
final class PaymentIntentService
{
    private const SLOW_RESPONSE_MS = 2500;

    private const TIMEOUT_AFTER_CHARGE_MS = 1000;

    private const METADATA_KEY_MAX_LENGTH = 40;

    private const METADATA_VALUE_MAX_LENGTH = 500;

    public function __construct(
        private readonly Ledger $ledger,
    ) {}

    /**
     * Create and confirm a payment intent.
     *
     * @param  array<string, mixed>  $params  amount (int, cents), currency, payment_method, confirm (true), metadata
     * @param  array<string, mixed>  $opts  idempotency_key
     *
     * @throws CardException when the card is declined
     * @throws InvalidRequestException when the parameters are invalid
     * @throws ApiConnectionException when the connection drops; the charge may have succeeded
     * @throws ApiErrorException for any other API failure
     */
    public function create(array $params, array $opts = []): PaymentIntent
    {
        [$amount, $currency, $method, $metadata] = $this->validateCreate($params);

        return $this->charge($amount, $currency, $method, $metadata);
    }

    /**
     * @param  array<string, string>  $metadata
     */
    private function charge(int $amount, string $currency, TestPaymentMethod $method, array $metadata): PaymentIntent
    {
        if ($method === TestPaymentMethod::ServerError) {
            throw new ApiErrorException('An unknown error occurred while processing your request.', 500, 'api_error');
        }

        if ($method === TestPaymentMethod::Slow) {
            Sleep::for(self::SLOW_RESPONSE_MS)->milliseconds();
        }

        $intent = new PaymentIntent(
            id: 'pi_'.Str::random(24),
            amount: $amount,
            currency: $currency,
            status: $method === TestPaymentMethod::ChargeDeclined
                ? PaymentIntent::STATUS_REQUIRES_PAYMENT_METHOD
                : PaymentIntent::STATUS_SUCCEEDED,
            payment_method: $method->value,
            metadata: $metadata,
            created: Carbon::now()->getTimestamp(),
        );

        $this->ledger->recordPaymentIntent($intent);

        if ($method === TestPaymentMethod::ChargeDeclined) {
            throw new CardException('Your card was declined.', 'generic_decline', $intent->id);
        }

        if ($method === TestPaymentMethod::TimeoutAfterCharge) {
            Sleep::for(self::TIMEOUT_AFTER_CHARGE_MS)->milliseconds();

            throw new ApiConnectionException(
                'Could not connect to Stripe (https://api.stripe.com/v1/payment_intents). The request timed out before a response was received.',
            );
        }

        return $intent;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{int, string, TestPaymentMethod, array<string, string>}
     */
    private function validateCreate(array $params): array
    {
        $amount = $params['amount'] ?? null;

        if (! is_int($amount) || $amount < 1) {
            throw new InvalidRequestException('Invalid positive integer: amount must be a whole number of cents greater than zero.', 'amount');
        }

        $currency = $params['currency'] ?? null;

        if (! is_string($currency) || preg_match('/^[a-z]{3}$/i', $currency) !== 1) {
            throw new InvalidRequestException('Invalid currency: must be a three-letter ISO code.', 'currency');
        }

        if (($params['confirm'] ?? false) !== true) {
            throw new InvalidRequestException('StripeFaker only supports creating payment intents with confirm=true.', 'confirm');
        }

        $token = $params['payment_method'] ?? null;
        $method = is_string($token) ? TestPaymentMethod::tryFrom($token) : null;

        if ($method === null) {
            throw new InvalidRequestException(
                sprintf("No such PaymentMethod: '%s'", is_string($token) ? $token : ''),
                'payment_method',
                'resource_missing',
            );
        }

        return [$amount, strtolower($currency), $method, $this->validateMetadata($params['metadata'] ?? [])];
    }

    /**
     * @return array<string, string>
     */
    private function validateMetadata(mixed $metadata): array
    {
        if (! is_array($metadata)) {
            throw new InvalidRequestException('Invalid metadata: must be an object of key-value pairs.', 'metadata');
        }

        $normalised = [];

        foreach ($metadata as $key => $value) {
            if (! is_string($key) || $key === '' || strlen($key) > self::METADATA_KEY_MAX_LENGTH) {
                throw new InvalidRequestException('Invalid metadata key: keys must be non-empty strings of at most 40 characters.', 'metadata');
            }

            if ($value !== null && ! is_scalar($value)) {
                throw new InvalidRequestException("Invalid metadata value for [{$key}]: values must be strings or numbers.", 'metadata');
            }

            $stringValue = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;

            if (strlen($stringValue) > self::METADATA_VALUE_MAX_LENGTH) {
                throw new InvalidRequestException("Invalid metadata value for [{$key}]: at most 500 characters.", 'metadata');
            }

            $normalised[$key] = $stringValue;
        }

        return $normalised;
    }
}
