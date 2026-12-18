<?php

namespace Giftwell\StripeFaker;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use JsonException;
use stdClass;

/**
 * Storage for "Stripe's side": every payment intent the simulator has created
 * and the events it has emitted about them.
 *
 * @internal
 */
final class Ledger
{
    public function __construct(
        private readonly ConnectionInterface $connection,
    ) {}

    public function connection(): ConnectionInterface
    {
        return $this->connection;
    }

    public function recordPaymentIntent(PaymentIntent $intent): void
    {
        $this->paymentIntentsTable()->insert([
            'id' => $intent->id,
            'amount' => $intent->amount,
            'currency' => $intent->currency,
            'status' => $intent->status,
            'payment_method' => $intent->payment_method,
            'metadata' => self::encode($intent->metadata),
            'created' => $intent->created,
            'recorded_at' => self::preciseNow(),
        ]);
    }

    public function findPaymentIntent(string $id): ?PaymentIntent
    {
        /** @var stdClass|null $row */
        $row = $this->paymentIntentsTable()->where('id', $id)->first();

        return $row === null ? null : self::hydrate($row);
    }

    /**
     * @return list<PaymentIntent>
     */
    public function paymentIntents(?string $status = null): array
    {
        $rows = $this->paymentIntentsTable()
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->orderBy('recorded_at')
            ->get();

        return array_values($rows->map(fn (stdClass $row): PaymentIntent => self::hydrate($row))->all());
    }

    /**
     * Successful charges, oldest first.
     *
     * @return list<PaymentIntent>
     */
    public function charges(): array
    {
        return $this->paymentIntents(PaymentIntent::STATUS_SUCCEEDED);
    }

    public function recordEvent(Event $event): void
    {
        $this->eventsTable()->insert([
            'id' => $event->id,
            'type' => $event->type,
            'data' => self::encode($event->data),
            'created' => $event->created,
            'recorded_at' => self::preciseNow(),
            'delivered_at' => null,
        ]);
    }

    /**
     * @return list<Event>
     */
    public function events(bool $undeliveredOnly = false): array
    {
        $rows = $this->eventsTable()
            ->when($undeliveredOnly, fn (Builder $query) => $query->whereNull('delivered_at'))
            ->orderBy('recorded_at')
            ->get();

        return array_values($rows->map(fn (stdClass $row): Event => Event::fromArray([
            'id' => $row->id,
            'type' => $row->type,
            'created' => (int) $row->created,
            'data' => self::decode($row->data),
        ]))->all());
    }

    public function markEventDelivered(string $id): void
    {
        $this->eventsTable()->where('id', $id)->update(['delivered_at' => Carbon::now()]);
    }

    /**
     * @throws JsonException
     */
    public static function encode(mixed $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws JsonException
     */
    public static function decode(string $json): array
    {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }

    public static function preciseNow(): string
    {
        return Carbon::now()->format('Y-m-d H:i:s.u');
    }

    private function paymentIntentsTable(): Builder
    {
        return $this->connection->table('stripe_faker_payment_intents');
    }

    private function eventsTable(): Builder
    {
        return $this->connection->table('stripe_faker_events');
    }

    private static function hydrate(stdClass $row): PaymentIntent
    {
        return PaymentIntent::fromArray([
            'id' => $row->id,
            'amount' => (int) $row->amount,
            'currency' => $row->currency,
            'status' => $row->status,
            'payment_method' => $row->payment_method,
            'metadata' => self::decode($row->metadata),
            'created' => (int) $row->created,
        ]);
    }
}
