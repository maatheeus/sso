# ─── SSO Project Makefile ─────────────────────────────────────────────────────
DC = docker compose

.PHONY: help up down build restart logs shell artisan composer migrate fresh test

help: ## Show available commands
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | \
		awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

# ─── Docker ───────────────────────────────────────────────────────────────────
up: ## Start all containers in background
	$(DC) up -d

down: ## Stop all containers
	$(DC) down

build: ## Build/rebuild images
	$(DC) build --no-cache

restart: ## Restart all containers
	$(DC) restart

logs: ## Follow logs (all services)
	$(DC) logs -f

logs-app: ## Follow app logs only
	$(DC) logs -f app

# ─── Application ──────────────────────────────────────────────────────────────
shell: ## Open bash shell in app container
	$(DC) exec app bash

artisan: ## Run artisan command: make artisan CMD="migrate"
	$(DC) exec app php artisan $(CMD)

composer: ## Run composer command: make composer CMD="require package"
	$(DC) exec app composer $(CMD)

# ─── Database ─────────────────────────────────────────────────────────────────
migrate: ## Run database migrations
	$(DC) exec app php artisan migrate

migrate-fresh: ## Drop all tables and re-run migrations + seeders
	$(DC) exec app php artisan migrate:fresh --seed

# ─── Testing ──────────────────────────────────────────────────────────────────
test: ## Run PHPUnit tests
	$(DC) exec app php artisan test

test-coverage: ## Run tests with coverage report
	$(DC) exec app php artisan test --coverage

# ─── Cache ────────────────────────────────────────────────────────────────────
cache-clear: ## Clear all application caches
	$(DC) exec app php artisan cache:clear
	$(DC) exec app php artisan config:clear
	$(DC) exec app php artisan route:clear
	$(DC) exec app php artisan view:clear

# ─── Setup ────────────────────────────────────────────────────────────────────
setup: ## First-time setup: build + start + key generate + migrate
	$(DC) build
	$(DC) up -d
	@echo "Waiting for DB to be ready..."
	@sleep 10
	$(DC) exec app php artisan key:generate --force
	$(DC) exec app php artisan migrate
	@echo ""
	@echo "✅  Setup complete! App running at http://localhost:8000"

