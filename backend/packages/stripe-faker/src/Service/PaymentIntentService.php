<?php

namespace Giftwell\StripeFaker\Service;

use Giftwell\StripeFaker\Event;
use Giftwell\StripeFaker\Exception\ApiConnectionException;
use Giftwell\StripeFaker\Exception\ApiErrorException;
use Giftwell\StripeFaker\Exception\CardException;
use Giftwell\StripeFaker\Exception\IdempotencyException;
use Giftwell\StripeFaker\Exception\InvalidRequestException;
use Giftwell\StripeFaker\IdempotencyStore;
use Giftwell\StripeFaker\Ledger;
use Giftwell\StripeFaker\PaymentIntent;
use Giftwell\StripeFaker\SearchQuery;
use Giftwell\StripeFaker\SearchResult;
use Giftwell\StripeFaker\TestPaymentMethod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mirrors \Stripe\Service\PaymentIntentService.
 */
final class PaymentIntentService
{
    private const SLOW_RESPONSE_MS = 2500;

    private const TIMEOUT_AFTER_CHARGE_MS = 1000;

    private const METADATA_KEY_MAX_LENGTH = 40;

    private const METADATA_VALUE_MAX_LENGTH = 500;

    private const IDEMPOTENCY_KEY_MAX_LENGTH = 255;

    private const SEARCH_DEFAULT_LIMIT = 10;

    private const SEARCH_MAX_LIMIT = 100;

    public function __construct(
        private readonly Ledger $ledger,
        private readonly IdempotencyStore $idempotency,
    ) {}

    /**
     * Create and confirm a payment intent.
     *
     * @param  array<string, mixed>  $params  amount (int, cents), currency, payment_method, confirm (true), metadata
     * @param  array<string, mixed>  $opts  idempotency_key
     *
     * @throws CardException when the card is declined
     * @throws InvalidRequestException when the parameters are invalid
     * @throws IdempotencyException when the idempotency key is reused with different parameters, or is in use
     * @throws ApiConnectionException when the connection drops; the charge may have succeeded
     * @throws ApiErrorException for any other API failure
     */
    public function create(array $params, array $opts = []): PaymentIntent
    {
        [$amount, $currency, $method, $metadata] = $this->validateCreate($params);
        $key = $this->idempotencyKey($opts);

        if ($key === null) {
            return $this->respond($this->process($amount, $currency, $method, $metadata), $method);
        }

        $requestHash = hash('sha256', Ledger::encode([$amount, $currency, $method->value, $metadata]));
        $stored = $this->idempotency->claim($key, $requestHash);

        if ($stored !== null) {
            return $this->replay(PaymentIntent::fromArray($stored));
        }

        try {
            $intent = $this->process($amount, $currency, $method, $metadata);
        } catch (Throwable $e) {
            $this->idempotency->release($key);

            throw $e;
        }

        $this->idempotency->complete($key, $intent->toArray());

        return $this->respond($intent, $method);
    }

    /**
     * @throws InvalidRequestException when no payment intent has this id
     */
    public function retrieve(string $id): PaymentIntent
    {
        return $this->ledger->findPaymentIntent($id)
            ?? throw new InvalidRequestException("No such payment_intent: '{$id}'", 'id', 'resource_missing', 404);
    }

    /**
     * Search payment intents, newest first.
     *
     * @param  array<string, mixed>  $params  query (e.g. "metadata['card_id']:'42'"), limit (1-100, default 10)
     *
     * @throws InvalidRequestException when the query is invalid
     */
    public function search(array $params): SearchResult
    {
        $query = $params['query'] ?? null;

        if (! is_string($query)) {
            throw new InvalidRequestException('Missing required param: query.', 'query');
        }

        $limit = $params['limit'] ?? self::SEARCH_DEFAULT_LIMIT;

        if (! is_int($limit) || $limit < 1 || $limit > self::SEARCH_MAX_LIMIT) {
            throw new InvalidRequestException('Invalid limit: must be an integer between 1 and 100.', 'limit');
        }

        $parsed = SearchQuery::parse($query);

        $matches = array_values(array_filter(
            array_reverse($this->ledger->paymentIntents()),
            $parsed->matches(...),
        ));

        return new SearchResult(array_slice($matches, 0, $limit), count($matches) > $limit);
    }

    /**
     * Record the payment intent and its event on "Stripe's side".
     *
     * @param  array<string, string>  $metadata
     */
    private function process(int $amount, string $currency, TestPaymentMethod $method, array $metadata): PaymentIntent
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
        $this->ledger->recordEvent(new Event(
            id: 'evt_'.Str::random(24),
            type: $intent->succeeded() ? Event::PAYMENT_INTENT_SUCCEEDED : Event::PAYMENT_INTENT_PAYMENT_FAILED,
            data: ['object' => $intent->toArray()],
            created: $intent->created,
        ));

        return $intent;
    }

    /**
     * Deliver the outcome of a freshly processed request to the caller.
     */
    private function respond(PaymentIntent $intent, TestPaymentMethod $method): PaymentIntent
    {
        if ($method === TestPaymentMethod::TimeoutAfterCharge) {
            Sleep::for(self::TIMEOUT_AFTER_CHARGE_MS)->milliseconds();

            throw new ApiConnectionException(
                'Could not connect to Stripe (https://api.stripe.com/v1/payment_intents). The request timed out before a response was received.',
            );
        }

        return $this->replay($intent);
    }

    /**
     * Return a stored result exactly as it was first produced.
     */
    private function replay(PaymentIntent $intent): PaymentIntent
    {
        if ($intent->status === PaymentIntent::STATUS_REQUIRES_PAYMENT_METHOD) {
            throw new CardException('Your card was declined.', 'generic_decline', $intent->id);
        }

        return $intent;
    }

    /**
     * @param  array<string, mixed>  $opts
     */
    private function idempotencyKey(array $opts): ?string
    {
        $key = $opts['idempotency_key'] ?? null;

        if ($key === null) {
            return null;
        }

        if (! is_string($key) || $key === '' || strlen($key) > self::IDEMPOTENCY_KEY_MAX_LENGTH) {
            throw new InvalidRequestException('Invalid idempotency key: must be a non-empty string of at most 255 characters.', 'idempotency_key');
        }

        return $key;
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
