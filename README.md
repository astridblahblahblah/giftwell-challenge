# Code Challenge

The instructions for this code challenge can be found in [CHALLENGE.md](CHALLENGE.md)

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

There are two ways to run Giftwell. Each has its own environment file in `backend/`:

| Setup | Env template | Database | Email | App URL |
|---|---|---|---|---|
| Docker (recommended) | `.env.example` | MariaDB | Mailpit | <http://localhost:8080> |
| SQLite (if you can't run Docker) | `.env.sqlite.example` | SQLite file | Log file | <http://localhost:5173> |

Both templates work as they are: everything runs locally, and the Stripe keys in them are fake test keys for StripeFaker. You don't need to fill anything in.

Start by cloning the repo and moving into it:

```bash
git clone <your-copy-of-this-repo> giftwell
cd giftwell
```

### Docker (recommended)

MariaDB via Docker is the recommended, production-like setup.

You'll need Docker (with Compose v2), Node 22+ and Make. Node runs on your machine to build the frontend; PHP, MariaDB and Mailpit run in containers.

**1. Start everything:**

```bash
make up
```

The first run takes a few minutes. It:

1. builds and starts the `php`, `mariadb` and `mailpit` containers
2. runs `composer install` inside the `php` container
3. copies `backend/.env.example` to `backend/.env` (only if `.env` doesn't exist yet)
4. generates `APP_KEY` in `.env` (only if it isn't set yet)
5. migrates and seeds the database
6. runs `npm ci` and builds the frontend
7. starts `nginx` and the `queue` worker

**2. Open the app:**

- App: <http://localhost:8080>
- Email inbox (Mailpit): <http://localhost:8025>. Cards sent by the app land here.

Running `make up` again is safe. It won't overwrite your `.env` or reseed a database that already has data. Use `make seed` to reset the data, `make down` to stop the containers, and `docker compose down -v` to delete the database volume as well.

**If ports 8080 or 8025 are taken:** set `APP_PORT` or `MAILPIT_PORT`, and update `APP_URL`, `FRONTEND_URL` and `STRIPE_WEBHOOK_URL` in `backend/.env` to match. For example:

```bash
APP_PORT=8081 make up
```

**Frontend development.** `make up` serves a production build of the frontend through nginx. For hot reloading, run the Vite dev server as well, then open <http://localhost:5173>. It proxies `/api` to `http://localhost:8080`; set `API_PROXY_TARGET` if you changed `APP_PORT`.

```bash
make dev
```

Run `make build` to refresh the nginx build after frontend changes.

Services: `nginx` (frontend and `/api`), `php` (PHP-FPM), `queue` (a queue worker), `mariadb` and `mailpit`.

### SQLite (if you can't run Docker)

You'll need PHP 8.4 (with the `pdo_sqlite`, `bcmath` and `intl` extensions), Composer and Node 22+.

**1. Install backend dependencies:**

```bash
cd backend
composer install
```

**2. Create `.env`, the database and the app key, then migrate and seed:**

```bash
composer run setup:sqlite
```

This is the same as running:

```bash
cp .env.sqlite.example .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate --seed --force
```

Use `.env.sqlite.example`, not `.env.example`. The latter points at the Docker MariaDB host and won't connect outside Docker. `setup:sqlite` won't overwrite an existing `.env`, so if you've already created one (for example by trying the Docker setup first), delete it before running the command.

**3. Start the API on <http://localhost:8000>:**

```bash
PHP_CLI_SERVER_WORKERS=4 php artisan serve
```

**4. In a second terminal, start the frontend:**

```bash
cd frontend
npm ci
API_PROXY_TARGET=http://localhost:8000 npm run dev
```

**5. Open the app at <http://localhost:5173>.**

Emails are written to `backend/storage/logs/laravel.log` instead of Mailpit. To reset the data, run `php artisan migrate:fresh --seed` in `backend/`.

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

**API.** A small JSON API in `backend/routes/api.php`, with controllers in `app/Http/Controllers/Api`. Campaigns are read-only and loaded for the campaign dropdown and info card. Cards are created at step 1 and updated if the donor goes back. `POST /api/donations` records a pending donation, charges the donor (one paid donation per card, with a Stripe idempotency key), marks it paid and links it to the card. The card email is sent by a queued job (`App\Jobs\SendGiftCard`), so the `queue` worker must be running. `POST /api/webhooks/stripe` settles any donation checkout couldn't confirm; run `make webhooks` to deliver StripeFaker's events locally. `GET /api/shared-cards/{token}` serves the public card page at `/cards/{token}`, linked from the card email. Related models can be requested with `?include=` (for example `?include=organisation`).

**Wizard.** The frontend is a single-page React app. `src/wizard/Wizard.tsx` holds the wizard state in a reducer (`src/wizard/state.ts`), and each step is its own component in `src/wizard/steps`. API calls go through a typed fetch wrapper in `src/api`. Money helpers (formatting, tip and total) live in `src/lib/money.ts`.

**StripeFaker.** `backend/packages/stripe-faker` stands in for the Stripe PHP SDK so everything runs offline. It mirrors the stripe-php API (`$stripe->paymentIntents->create(...)`, `Webhook::constructEvent(...)`), keeps its own ledger of charges, and supports test payment methods that succeed, decline, time out or fail. Its [README](backend/packages/stripe-faker/README.md) documents the behaviour. In the app, the Summary step has a "Simulated payment method" selector to pick one.

**Mail.** `App\Mail\GiftCardMail` renders the card email (themed to the chosen design) with the sender's message. In Docker, it is delivered to Mailpit.

## Seed data

The seeders create 15 organisations, 60 campaigns, around 15,000 historical donations and 200 cards, with a fixed random seed so everyone gets the same data. Seeding takes a few seconds.
