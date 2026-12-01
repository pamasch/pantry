# Pantry — dev shortcuts around docker compose.
# Most targets run inside the running stack, so start it first: make up

DC      := docker compose
BACKEND := $(DC) exec backend
FRONT   := $(DC) exec frontend
ARGS    ?=

.DEFAULT_GOAL := help
.PHONY: help up down restart build rebuild ps logs \
        test test-backend test-frontend test-db lint analyse fmt check \
        migrate migration fixtures console composer npm db sh-backend sh-frontend \
        clean

help: ## Show targets
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | \
		awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

# ---- Stack ------------------------------------------------------------------
up: ## Build if needed and start everything (frontend :5173, API :8080)
	$(DC) up -d --build
	@echo "Frontend: http://localhost:5173  API: http://localhost:8080/api"

down: ## Stop and remove containers (keeps the database)
	$(DC) down

restart: down up ## Restart the stack

build: ## Rebuild images
	$(DC) build

rebuild: ## Rebuild images from scratch (no cache)
	$(DC) build --no-cache --pull

ps: ## List containers
	$(DC) ps

logs: ## Follow logs (one service: make logs ARGS=backend)
	$(DC) logs -f --tail=100 $(ARGS)

# ---- Quality ----------------------------------------------------------------
test: test-backend test-frontend ## Run all tests

test-db: ## Create and migrate the pantry_test database
	$(DC) exec database mariadb --user=root --password=root -e \
		"CREATE DATABASE IF NOT EXISTS pantry_test; GRANT ALL ON pantry_test.* TO 'pantry'@'%';"
	$(BACKEND) php bin/console doctrine:migrations:migrate --no-interaction --env=test

test-backend: test-db ## PHPUnit: unit + API tests against pantry_test
	$(DC) exec -e APP_ENV=test backend php bin/phpunit $(ARGS)

test-frontend: ## Frontend test suite with React Testing Library
	$(FRONT) npm run test -- $(ARGS)

lint: analyse ## Static checks: PHPStan, formatting, oxlint, container
	$(BACKEND) vendor/bin/php-cs-fixer check --show-progress=none
	$(BACKEND) php bin/console lint:container
	$(FRONT) npm run format:check
	$(FRONT) npm run lint

analyse: ## PHPStan (level 9) on backend src + tests
	$(BACKEND) php bin/console cache:warmup -q
	$(BACKEND) vendor/bin/phpstan analyse --no-progress --memory-limit=1G

fmt: ## Format all code (PHP CS Fixer + Prettier)
	$(BACKEND) vendor/bin/php-cs-fixer fix --show-progress=none
	$(FRONT) npm run format

check: lint test ## Everything CI runs: lint, type-check/build, tests
	$(FRONT) npm run build

# ---- Database ---------------------------------------------------------------
migrate: ## Run pending Doctrine migrations
	$(BACKEND) php bin/console doctrine:migrations:migrate --no-interaction

migration: ## Generate a migration from entity changes
	$(BACKEND) php bin/console doctrine:migrations:diff

fixtures: ## Load sample pantry items + recipes (WIPES the database)
	@read -p "This replaces all data in the dev database. Continue? [y/N] " a && [ "$$a" = y ]
	$(BACKEND) php bin/console doctrine:fixtures:load --no-interaction

db: ## MariaDB shell on the dev database
	$(DC) exec database mariadb -u pantry -p pantry pantry

# ---- Inside the containers --------------------------------------------------
console: ## Symfony console: make console ARGS="debug:router"
	$(BACKEND) php bin/console $(ARGS)

composer: ## Composer in backend: make composer ARGS="require foo/bar"
	$(BACKEND) composer $(ARGS)

npm: ## npm in frontend: make npm ARGS="install foo"
	$(FRONT) npm $(ARGS)

sh-backend: ## Shell in the backend container
	$(BACKEND) bash

sh-frontend: ## Shell in the frontend container
	$(FRONT) sh

# ---- Cleanup ----------------------------------------------------------------
clean: ## Remove containers, volumes (database!) and built images
	@read -p "Delete the database volume and project images? [y/N] " a && [ "$$a" = y ]
	$(DC) down -v --rmi local --remove-orphans
