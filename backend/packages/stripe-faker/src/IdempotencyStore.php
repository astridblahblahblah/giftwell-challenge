<?php

namespace Giftwell\StripeFaker;

use Giftwell\StripeFaker\Exception\IdempotencyException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use stdClass;

/**
 * Stores the result of each idempotent request, as Stripe does.
 *
 * A key is claimed before the request runs (the unique index makes the claim
 * atomic), then completed with the response. Replays with the same parameters
 * receive the stored response; anything else is rejected.
 *
 * @internal
 */
final class IdempotencyStore
{
    public function __construct(
        private readonly ConnectionInterface $connection,
    ) {}

    /**
     * Claim a key for a request.
     *
     * @return array<array-key, mixed>|null the stored response when the request has already completed,
     *                                      or null when the caller now owns the key and should run the request
     *
     * @throws IdempotencyException when the key was used with different parameters or is still in progress
     */
    public function claim(string $key, string $requestHash): ?array
    {
        try {
            $this->table()->insert([
                'key' => $key,
                'request_hash' => $requestHash,
                'response' => null,
                'created_at' => Carbon::now(),
            ]);

            return null;
        } catch (UniqueConstraintViolationException) {
            // Another request has used this key; fall through and inspect it.
        }

        /** @var stdClass|null $existing */
        $existing = $this->table()->where('key', $key)->first();

        if ($existing === null) {
            // The other request released the key between our insert and select.
            return $this->claim($key, $requestHash);
        }

        if (! hash_equals($existing->request_hash, $requestHash)) {
            throw IdempotencyException::parametersMismatch($key);
        }

        if ($existing->response === null) {
            throw IdempotencyException::inProgress($key);
        }

        return Ledger::decode($existing->response);
    }

    /**
     * @param  array<array-key, mixed>  $response
     */
    public function complete(string $key, array $response): void
    {
        $this->table()->where('key', $key)->update(['response' => Ledger::encode($response)]);
    }

    /**
     * Forget a claimed key so the request can be retried. Used when a request
     * fails before it has any effect.
     */
    public function release(string $key): void
    {
        $this->table()->where('key', $key)->whereNull('response')->delete();
    }

    private function table(): Builder
    {
        return $this->connection->table('stripe_faker_idempotency_keys');
    }
}
