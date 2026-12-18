<?php

return [

    /*
    |--------------------------------------------------------------------------
    | API keys
    |--------------------------------------------------------------------------
    |
    | Only test-mode keys are accepted. The simulator never talks to Stripe.
    |
    */

    'secret' => env('STRIPE_SECRET', 'sk_test_fake_local'),

    'webhook_secret' => env('STRIPE_WEBHOOK_SECRET', 'whsec_fake_local'),

    /*
    |--------------------------------------------------------------------------
    | Webhook delivery
    |--------------------------------------------------------------------------
    |
    | Where `php artisan stripe-faker:send-webhooks` delivers events.
    |
    */

    'webhook_url' => env('STRIPE_WEBHOOK_URL', 'http://localhost:8000/api/webhooks/stripe'),

    /*
    |--------------------------------------------------------------------------
    | Database connection
    |--------------------------------------------------------------------------
    |
    | The simulator stores "Stripe's side" of the world in its own tables.
    | By default it uses a dedicated copy of the default connection so its
    | writes behave like an external service: they are not part of any
    | transaction the application opens. Set `connection` to use a specific
    | connection instead, or turn `isolate_connection` off to share the
    | application's connection (useful in tests that roll back).
    |
    */

    'connection' => env('STRIPE_FAKER_CONNECTION'),

    'isolate_connection' => (bool) env('STRIPE_FAKER_ISOLATE_CONNECTION', true),

];
