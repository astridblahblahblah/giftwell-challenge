<?php

namespace Giftwell\StripeFaker\Console;

use Giftwell\StripeFaker\Ledger;
use Giftwell\StripeFaker\WebhookSignature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class SendWebhooksCommand extends Command
{
    protected $signature = 'stripe-faker:send-webhooks
        {--url= : Deliver to this URL instead of the configured STRIPE_WEBHOOK_URL}';

    protected $description = 'Deliver undelivered StripeFaker events to the webhook endpoint, signed like Stripe does';

    public function handle(Ledger $ledger): int
    {
        $url = $this->option('url') ?: config('stripe-faker.webhook_url');
        $secret = config('stripe-faker.webhook_secret');

        if (! is_string($url) || $url === '' || ! is_string($secret) || $secret === '') {
            $this->components->error('Set STRIPE_WEBHOOK_URL and STRIPE_WEBHOOK_SECRET first.');

            return self::FAILURE;
        }

        $events = $ledger->events(undeliveredOnly: true);

        if ($events === []) {
            $this->components->info('No undelivered events.');

            return self::SUCCESS;
        }

        $failures = 0;

        foreach ($events as $event) {
            $payload = Ledger::encode($event->toArray());

            try {
                $response = Http::withBody($payload, 'application/json')
                    ->withHeaders([
                        'Stripe-Signature' => WebhookSignature::header($payload, $secret, Carbon::now()->getTimestamp()),
                        'User-Agent' => 'Stripe/1.0 (+https://stripe.com/docs/webhooks)',
                    ])
                    ->timeout(10)
                    ->post($url);
            } catch (ConnectionException $e) {
                $this->components->error("Could not reach {$url}: {$e->getMessage()}");

                return self::FAILURE;
            }

            $line = "{$event->id} {$event->type} → HTTP {$response->status()}";

            if ($response->successful()) {
                $ledger->markEventDelivered($event->id);
                $this->components->twoColumnDetail($line, '<fg=green>delivered</>');
            } else {
                $failures++;
                $this->components->twoColumnDetail($line, '<fg=red>will retry</>');
            }
        }

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}
