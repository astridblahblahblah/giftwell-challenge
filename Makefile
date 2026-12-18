.DEFAULT_GOAL := help

COMPOSE := docker compose
PHP     := $(COMPOSE) exec php
ARTISAN := $(PHP) php artisan
NPM     := npm --prefix frontend

export DOCKER_UID := $(shell id -u)
export DOCKER_GID := $(shell id -g)

.PHONY: help
help: ## Show available targets
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2}'

.PHONY: up
up: ## Build and start everything, install dependencies, migrate and seed
	$(COMPOSE) up -d --build --wait php mariadb mailpit
	$(PHP) composer install --no-interaction
	$(PHP) sh -c '[ -f .env ] || cp .env.example .env'
	$(PHP) sh -c 'grep -q "^APP_KEY=base64" .env || php artisan key:generate'
	$(ARTISAN) migrate --seed --force
	$(NPM) ci
	$(NPM) run build
	$(COMPOSE) up -d nginx queue
	@echo ""
	@echo "Giftwell is running at http://localhost:8080 (email: http://localhost:8025)"

.PHONY: down
down: ## Stop all containers
	$(COMPOSE) down

.PHONY: seed
seed: ## Reset the database and reseed it
	$(ARTISAN) migrate:fresh --seed --force

.PHONY: dev
dev: ## Run the Vite dev server on http://localhost:5173 (proxies /api to :8080)
	$(NPM) run dev

.PHONY: build
build: ## Build the frontend for nginx
	$(NPM) run build

.PHONY: test
test: test-backend test-frontend ## Run all tests

.PHONY: test-backend
test-backend:
	$(ARTISAN) test

.PHONY: test-frontend
test-frontend:
	$(NPM) run test -- --run

.PHONY: lint
lint: ## Check code style (Pint, ESLint, Prettier)
	$(PHP) vendor/bin/pint --test
	$(NPM) run lint
	$(NPM) run format:check

.PHONY: format
format: ## Fix code style
	$(PHP) vendor/bin/pint
	$(NPM) run format

.PHONY: analyse
analyse: ## Static analysis (PHPStan, tsc)
	$(PHP) vendor/bin/phpstan analyse --memory-limit=1G
	$(NPM) run typecheck

.PHONY: charges
charges: ## List charges processed by StripeFaker
	$(ARTISAN) stripe-faker:charges

.PHONY: webhooks
webhooks: ## Deliver pending StripeFaker webhooks to the app
	$(ARTISAN) stripe-faker:send-webhooks

.PHONY: db
db: ## Open a MariaDB shell
	$(COMPOSE) exec mariadb mariadb -ugiftwell -psecret giftwell

.PHONY: shell
shell: ## Open a shell in the PHP container
	$(PHP) sh

.PHONY: logs
logs: ## Follow container logs
	$(COMPOSE) logs -f
