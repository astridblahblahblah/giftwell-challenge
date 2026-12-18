# Giftwell

Donate to a cause on someone's behalf and send them a greeting card about it.

Giftwell is a four-step wizard:

1. **Card**: who it's for, a design, and a message.
2. **Campaign**: pick the campaign to donate to.
3. **Donation**: amount, an optional platform tip, and the donor's details.
4. **Summary & pay**: review, pay, and the card is emailed to the recipient.

All amounts are in Australian dollars. There are no user accounts.

## Stack

| Area | Tech |
|---|---|
| API | PHP 8.4, Laravel 12, MariaDB 11 |
| Frontend | React 19, TypeScript, Vite |
| Payments | `giftwell/stripe-faker`, a local Stripe simulator (see below) |
| Email | Mailpit (local SMTP inbox) |
| Tooling | Pest, Larastan (PHPStan level 8), Pint, ESLint, Prettier, Vitest, MSW |

```
backend/                     Laravel API
backend/packages/stripe-faker/  Stripe simulator (local Composer package)
frontend/                    React SPA
docker/                      nginx and PHP-FPM config
docker-compose.yml
Makefile
```

## Getting started

### Docker (recommended)

MariaDB via Docker is the recommended, production-like setup.

You'll need Docker, Node 22+ and Make.

```bash
make up
```

This builds the containers, installs dependencies, migrates and seeds the database, and builds the frontend. Then open:

- App: <http://localhost:8080>
- Email inbox (Mailpit): <http://localhost:8025>

If those ports are taken, set `APP_PORT` or `MAILPIT_PORT` (for example `APP_PORT=8081 make up`).

**Frontend development.** `make up` serves a production build of the frontend through nginx. For hot reloading, run the Vite dev server as well; it proxies `/api` to `http://localhost:8080`:

```bash
make dev
```

and open <http://localhost:5173>. Run `make build` to refresh the nginx build after frontend changes.

Services: `nginx` (frontend and `/api`), `php` (PHP-FPM), `queue` (a queue worker), `mariadb` and `mailpit`.

### SQLite (if you can't run Docker)

You'll need PHP 8.4 (with `pdo_sqlite`, `bcmath`, `intl`), Composer and Node 22+.

```bash
cd backend
composer install
composer run setup:sqlite          # copies .env.sqlite.example to .env, migrates and seeds
PHP_CLI_SERVER_WORKERS=4 php artisan serve
```

In another terminal:

```bash
cd frontend
npm ci
API_PROXY_TARGET=http://localhost:8000 npm run dev
```

Open <http://localhost:5173>. Emails are written to `backend/storage/logs/laravel.log` instead of Mailpit.

## Commands

| Command | What it does |
|---|---|
| `make test` | Backend (Pest) and frontend (Vitest) tests |
| `make lint` | Pint, ESLint and Prettier checks |
| `make format` | Fix code style |
| `make analyse` | PHPStan and `tsc` |
| `make seed` | Reset and reseed the database |
| `make charges` | `php artisan stripe-faker:charges`: what the payment provider has charged |
| `make webhooks` | `php artisan stripe-faker:send-webhooks`: deliver pending payment webhooks to the app |
| `make shell` / `make db` | Shell in the PHP container / MariaDB shell |
| `make help` | Everything else |

Without Docker, run the same things directly: `php artisan test`, `vendor/bin/pint`, `vendor/bin/phpstan analyse`, `npm run lint`, `npm run typecheck`, `npm run test`.

## Architecture

**API.** A small JSON API in `backend/routes/api.php`, with controllers in `app/Http/Controllers/Api`. Campaigns are read-only and loaded for the campaign dropdown and info card. Cards are created at step 1 and updated if the donor goes back. `POST /api/donations` charges the donor, records the donation, links it to the card and sends the card email. Related models can be requested with `?include=` (for example `?include=organisation`).

**Wizard.** The frontend is a single-page React app. `src/wizard/Wizard.tsx` holds the wizard state in a reducer (`src/wizard/state.ts`), and each step is its own component in `src/wizard/steps`. API calls go through a typed fetch wrapper in `src/api`. Money helpers (formatting, tip and total) live in `src/lib/money.ts`.

**StripeFaker.** `backend/packages/stripe-faker` stands in for the Stripe PHP SDK so everything runs offline. It mirrors the stripe-php API (`$stripe->paymentIntents->create(...)`, `Webhook::constructEvent(...)`), keeps its own ledger of charges, and supports test payment methods that succeed, decline, time out or fail. Its [README](backend/packages/stripe-faker/README.md) documents the behaviour. In the app, the Summary step has a "Simulated payment method" selector to pick one.

**Mail.** `App\Mail\GiftCardMail` renders the card email (themed to the chosen design) with the sender's message. In Docker, it is delivered to Mailpit.

## Seed data

The seeders create 15 organisations, 60 campaigns, around 15,000 historical donations and 200 cards, with a fixed random seed so everyone gets the same data. Seeding takes a few seconds.
