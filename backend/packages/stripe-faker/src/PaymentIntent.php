<?php

namespace Giftwell\StripeFaker;

use JsonSerializable;
use UnexpectedValueException;

/**
 * Mirrors the fields of \Stripe\PaymentIntent that the app relies on.
 */
final readonly class PaymentIntent implements JsonSerializable
{
    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_REQUIRES_PAYMENT_METHOD = 'requires_payment_method';

    /**
     * @param  array<string, string>  $metadata
     */
    public function __construct(
        public string $id,
        public int $amount,
        public string $currency,
        public string $status,
        public string $payment_method,
        public array $metadata,
        public int $created,
    ) {}

    public function succeeded(): bool
    {
        return $this->status === self::STATUS_SUCCEEDED;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $metadata = $data['metadata'] ?? [];

        if (! is_array($metadata)) {
            throw new UnexpectedValueException('PaymentIntent metadata must be an object.');
        }

        return new self(
            id: self::string($data, 'id'),
            amount: self::int($data, 'amount'),
            currency: self::string($data, 'currency'),
            status: self::string($data, 'status'),
            payment_method: self::string($data, 'payment_method'),
            metadata: array_map(strval(...), array_filter($metadata, is_scalar(...))),
            created: self::int($data, 'created'),
        );
    }

    /**
     * @return array{id: string, object: string, amount: int, amount_received: int, currency: string, status: string, payment_method: string, metadata: array<string, string>, created: int}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'object' => 'payment_intent',
            'amount' => $this->amount,
            'amount_received' => $this->succeeded() ? $this->amount : 0,
            'currency' => $this->currency,
            'status' => $this->status,
            'payment_method' => $this->payment_method,
            'metadata' => $this->metadata,
            'created' => $this->created,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private static function string(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (! is_string($value)) {
            throw new UnexpectedValueException("PaymentIntent field [{$key}] must be a string.");
        }

        return $value;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private static function int(array $data, string $key): int
    {
        $value = $data[$key] ?? null;

        if (! is_int($value)) {
            throw new UnexpectedValueException("PaymentIntent field [{$key}] must be an integer.");
        }

        return $value;
    }
}
