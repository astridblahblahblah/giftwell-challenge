<?php

namespace Giftwell\StripeFaker;

use Giftwell\StripeFaker\Console\ListChargesCommand;
use Giftwell\StripeFaker\Console\SendWebhooksCommand;
use Giftwell\StripeFaker\Service\PaymentIntentService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\ServiceProvider;

class StripeFakerServiceProvider extends ServiceProvider
{
    public const ISOLATED_CONNECTION = 'stripe_faker';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/stripe-faker.php', 'stripe-faker');

        $this->app->singleton(Ledger::class, fn (): Ledger => new Ledger($this->connection()));

        $this->app->singleton(
            IdempotencyStore::class,
            fn (Application $app): IdempotencyStore => new IdempotencyStore($app->make(Ledger::class)->connection()),
        );

        $this->app->singleton(StripeFakerClient::class, function (Application $app): StripeFakerClient {
            return new StripeFakerClient(
                apiKey: $this->configString('stripe-faker.secret'),
                paymentIntents: $app->make(PaymentIntentService::class),
            );
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                ListChargesCommand::class,
                SendWebhooksCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../config/stripe-faker.php' => config_path('stripe-faker.php'),
            ], 'stripe-faker-config');
        }
    }

    /**
     * The connection the simulator's tables are read and written through.
     */
    protected function connection(): ConnectionInterface
    {
        /** @var DatabaseManager $db */
        $db = $this->app->make('db');

        $configured = config('stripe-faker.connection');

        if (is_string($configured) && $configured !== '') {
            return $db->connection($configured);
        }

        if (! config('stripe-faker.isolate_connection') || $this->defaultIsInMemorySqlite()) {
            return $db->connection();
        }

        if (config('database.connections.'.self::ISOLATED_CONNECTION) === null) {
            config([
                'database.connections.'.self::ISOLATED_CONNECTION => config('database.connections.'.$db->getDefaultConnection()),
            ]);
        }

        return $db->connection(self::ISOLATED_CONNECTION);
    }

    /**
     * An in-memory SQLite database cannot be shared between two connections.
     */
    private function defaultIsInMemorySqlite(): bool
    {
        $default = config('database.default');
        $driver = config("database.connections.{$default}.driver");
        $database = config("database.connections.{$default}.database");

        return $driver === 'sqlite' && $database === ':memory:';
    }

    private function configString(string $key): string
    {
        $value = config($key);

        return is_string($value) ? $value : '';
    }
}
