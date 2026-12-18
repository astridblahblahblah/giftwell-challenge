<?php

namespace Giftwell\StripeFaker;

use JsonSerializable;
use UnexpectedValueException;

/**
 * Mirrors \Stripe\Event. `data['object']` holds the resource the event is about.
 */
final readonly class Event implements JsonSerializable
{
    public const PAYMENT_INTENT_SUCCEEDED = 'payment_intent.succeeded';

    public const PAYMENT_INTENT_PAYMENT_FAILED = 'payment_intent.payment_failed';

    /**
     * @param  array{object: array<string, mixed>}  $data
     */
    public function __construct(
        public string $id,
        public string $type,
        public array $data,
        public int $created,
    ) {}

    /**
     * @param  array<array-key, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        $id = $payload['id'] ?? null;
        $type = $payload['type'] ?? null;
        $created = $payload['created'] ?? null;
        $object = $payload['data']['object'] ?? null;

        if (! is_string($id) || ! is_string($type) || ! is_int($created) || ! is_array($object)) {
            throw new UnexpectedValueException('Invalid event payload.');
        }

        /** @var array<string, mixed> $object */
        return new self($id, $type, ['object' => $object], $created);
    }

    /**
     * The payment intent this event is about.
     *
     * @throws UnexpectedValueException when the event is not about a payment intent
     */
    public function paymentIntent(): PaymentIntent
    {
        if (($this->data['object']['object'] ?? null) !== 'payment_intent') {
            throw new UnexpectedValueException("Event {$this->id} is not about a payment intent.");
        }

        return PaymentIntent::fromArray($this->data['object']);
    }

    /**
     * @return array{id: string, object: string, type: string, created: int, data: array{object: array<string, mixed>}}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'object' => 'event',
            'type' => $this->type,
            'created' => $this->created,
            'data' => $this->data,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
