# giftwell/stripe-faker

Simulates the parts of Stripe's API this app uses. Treat it like a third-party SDK: don't change its internals.

The API mirrors [stripe-php](https://github.com/stripe/stripe-php), so code written against it should port to the real SDK with little more than a namespace change. Nothing here talks to the network except `stripe-faker:send-webhooks`, which calls your own app.

## Usage

The client is bound in the container:

```php
use Giftwell\StripeFaker\StripeFakerClient;

$stripe = app(StripeFakerClient::class);

$intent = $stripe->paymentIntents->create([
    'amount' => 5500,                // integer, in cents
    'currency' => 'aud',
    'payment_method' => 'tok_visa',  // see "Test payment methods"
    'confirm' => true,               // required; only confirmed intents are supported
    'metadata' => ['card_id' => '42'],
], [
    'idempotency_key' => 'a-unique-key-per-attempt', // optional
]);

$intent->id;      // "pi_..."
$intent->status;  // "succeeded"
```

### Methods

| Method | Returns | Notes |
|---|---|---|
| `paymentIntents->create(array $params, array $opts = [])` | `PaymentIntent` | `$opts['idempotency_key']` supported. |
| `paymentIntents->retrieve(string $id)` | `PaymentIntent` | Throws `InvalidRequestException` (404) if not found. |
| `paymentIntents->search(array $params)` | `SearchResult` | `query` and optional `limit` (1–100, default 10). Newest first. |
| `Webhook::constructEvent(string $payload, string $sigHeader, string $secret)` | `Event` | Verifies the `Stripe-Signature` header (300s tolerance). |

`amount` must be a positive integer number of cents. Anything else (floats, numeric strings, zero) is rejected with an `InvalidRequestException`, as Stripe does.

### Search

A subset of [Stripe's search query language](https://docs.stripe.com/search#search-query-language): exact-match clauses joined with `AND`.

```php
$stripe->paymentIntents->search([
    'query' => "metadata['card_id']:'42' AND status:'succeeded'",
]);
```

Supported fields: `metadata['<key>']`, `status`, `currency`, `amount`.

Unlike Stripe, results are available immediately (Stripe's search index can lag by up to a minute).

## Test payment methods

| Token | Behaviour |
|---|---|
| `tok_visa` | Succeeds immediately. |
| `tok_slow` | Succeeds after a 2.5 second delay. |
| `tok_chargeDeclined` | Throws `CardException` (`card_declined`). Nothing is charged. |
| `tok_timeout_after_charge` | The charge **succeeds**, then the connection drops: throws `ApiConnectionException` after 1 second. |
| `tok_server_error` | Throws `ApiErrorException` (500) before anything is charged. |

## Exceptions

All live in `Giftwell\StripeFaker\Exception`.

| Exception | When |
|---|---|
| `ApiErrorException` | Base class for API errors. Thrown directly for server errors. |
| `CardException` | The card was declined. |
| `InvalidRequestException` | Invalid parameters, or a resource that doesn't exist. |
| `IdempotencyException` | An idempotency key was reused with different parameters (400), or while its first request is still running (409). |
| `ApiConnectionException` | The connection failed. The outcome is unknown: the request may have been processed. |
| `AuthenticationException` | The API key is not a test key. |
| `SignatureVerificationException` | A webhook signature is missing, wrong or outside the tolerance. Not an `ApiErrorException`. |

## Idempotency

Behaves like [Stripe's idempotent requests](https://docs.stripe.com/api/idempotent_requests):

- The first request with a key runs normally and its result is stored.
- Repeating the request with the same key and the same parameters returns the stored result without charging again. This includes declines, and requests whose connection dropped after the charge.
- Reusing a key with different parameters throws `IdempotencyException` (400).
- Using a key while its first request is still in progress throws `IdempotencyException` (409).
- Requests that fail validation, or fail with a server error before anything happens, don't store a result, so the key can be retried.

Keys never expire in the simulator.

## Webhooks

Every processed payment intent records an event: `payment_intent.succeeded` or `payment_intent.payment_failed`. Events are not pushed automatically. Deliver them with:

```bash
php artisan stripe-faker:send-webhooks
```

This POSTs each undelivered event to `STRIPE_WEBHOOK_URL` with a `Stripe-Signature: t=<timestamp>,v1=<hmac>` header signed with `STRIPE_WEBHOOK_SECRET`. Events that don't get a 2xx response stay undelivered and are retried on the next run.

## Inspecting charges

```bash
php artisan stripe-faker:charges          # successful charges
php artisan stripe-faker:charges --all    # include declined intents
```

This is "Stripe's side" of the world: compare it with the app's own records.

## Testing

```php
use Giftwell\StripeFaker\StripeFaker;

StripeFaker::assertChargedTimes(1);
StripeFaker::charges(); // list<PaymentIntent>
```

The delays for `tok_slow` and `tok_timeout_after_charge` use Laravel's `Sleep`, so `Sleep::fake()` makes tests instant.

## Configuration

| Env | Default | |
|---|---|---|
| `STRIPE_SECRET` | `sk_test_fake_local` | Must start with `sk_test_`. |
| `STRIPE_WEBHOOK_SECRET` | `whsec_fake_local` | Used to sign and verify webhooks. |
| `STRIPE_WEBHOOK_URL` | `http://localhost:8000/api/webhooks/stripe` | Where `send-webhooks` delivers. |
| `STRIPE_FAKER_CONNECTION` | default connection | Database connection for the simulator's tables. |
| `STRIPE_FAKER_ISOLATE_CONNECTION` | `true` | Use a separate connection so the simulator's writes are not part of the app's database transactions, as with a real external service. Turned off in the test suite so `RefreshDatabase` can roll everything back. |

The simulator's tables (`stripe_faker_*`) are created by the package's migrations, which run with `php artisan migrate`.
