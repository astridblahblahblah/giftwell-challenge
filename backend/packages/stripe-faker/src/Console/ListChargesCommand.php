<?php

namespace Giftwell\StripeFaker\Console;

use Giftwell\StripeFaker\Ledger;
use Giftwell\StripeFaker\PaymentIntent;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ListChargesCommand extends Command
{
    protected $signature = 'stripe-faker:charges
        {--all : Include payment intents that did not succeed}
        {--limit=50 : Show at most this many, newest last}';

    protected $description = 'List the charges StripeFaker has processed (what Stripe would show in its dashboard)';

    public function handle(Ledger $ledger): int
    {
        $intents = $this->option('all') ? $ledger->paymentIntents() : $ledger->charges();
        $limit = max(1, (int) $this->option('limit'));
        $shown = array_slice($intents, -$limit);

        if ($shown === []) {
            $this->components->info('No charges yet.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Amount', 'Status', 'Payment method', 'Metadata', 'Created'],
            array_map(fn (PaymentIntent $intent): array => [
                $intent->id,
                self::money($intent->amount, $intent->currency),
                $intent->status,
                $intent->payment_method,
                self::metadata($intent->metadata),
                Carbon::createFromTimestamp($intent->created)->toDateTimeString(),
            ], $shown),
        );

        $succeeded = array_filter($intents, fn (PaymentIntent $intent): bool => $intent->succeeded());
        $total = array_sum(array_map(fn (PaymentIntent $intent): int => $intent->amount, $succeeded));

        $this->line(sprintf(
            '%d successful charge(s) totalling %s%s.',
            count($succeeded),
            number_format($total / 100, 2),
            count($intents) > count($shown) ? sprintf(' (showing the last %d)', count($shown)) : '',
        ));

        return self::SUCCESS;
    }

    private static function money(int $cents, string $currency): string
    {
        return number_format($cents / 100, 2).' '.strtoupper($currency);
    }

    /**
     * @param  array<string, string>  $metadata
     */
    private static function metadata(array $metadata): string
    {
        return implode(', ', array_map(
            fn (string $key, string $value): string => "{$key}={$value}",
            array_keys($metadata),
            $metadata,
        ));
    }
}
