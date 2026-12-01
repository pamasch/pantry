# Pantry

Tracks what's in your pantry, ranks your recipes by how much of each you can
already cook, weighted so recipes using soon-to-expire ingredients are
promoted, and generates a shopping list of exactly what's missing.

A portfolio project built to show a fullstack stack end to end: a rich
domain model with value objects, a custom ranking query, and a typed React
frontend. Not a product — see `docs/adr/` for the reasoning behind the
choices below.

## Stack

- **Frontend:** React + TypeScript, MUI (light, flat theme), Vite
- **Backend:** Symfony 7.4 (LTS) API, DTOs validated via `#[MapRequestPayload]`
- **Database:** MariaDB + Doctrine ORM, with migrations
- **Everything:** `docker compose`

## Running it

### With Docker

```bash
make up        # = docker compose up -d --build
make fixtures  # optional: seed sample pantry items and recipes
```

- Frontend: http://localhost:5173
- Backend API: http://localhost:8080/api

The database schema is created and migrated automatically on first start.
Fixtures purge the database, so seeding is opt-in rather than automatic
(`make fixtures` asks before it does so — see `backend/docker/entrypoint.sh`).

`make` on its own lists every target: `make test`, `make lint`,
`make check` (everything CI runs), `make migrate`, `make db` (a MariaDB
shell), `make console ARGS="debug:router"`, and so on. They all run
inside the containers, so you need nothing installed but Docker and `make`.

### Without Docker

**Backend** (needs PHP 8.3+ with `pdo_mysql`, `bcmath`, `intl`, and a
MariaDB/MySQL server):

```bash
cd backend
composer install
cp .env .env.local   # edit DATABASE_URL to point at your database
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load   # optional sample data
php -S 127.0.0.1:8080 -t public
```

**Frontend** (needs Node 24+):

```bash
cd frontend
npm install
echo "VITE_API_BASE_URL=http://127.0.0.1:8080/api" > .env.development.local
npm run dev
```

## Testing

With the Docker stack running:

```bash
make test           # both suites
make test-backend   # creates + migrates pantry_test on first run
make test-frontend
```

Without Docker:

```bash
# Backend: domain unit tests (Quantity, ExpiryState, Diet), service unit
# tests with mocked dependencies, and API tests against a real database
# (each wrapped in a transaction rolled back by dama/doctrine-test-bundle)
cd backend && php bin/phpunit

# Frontend: Vitest + React Testing Library
cd frontend && npm run test
```

Static checks: `make lint` runs PHPStan (level 9, with the Symfony and
Doctrine extensions), PHP CS Fixer (Symfony rules), Prettier and oxlint;
`make fmt` formats everything.

CI (`.github/workflows/ci.yml`) runs all of these plus both test suites
and the frontend type-check/build on every push and pull request.

## The domain model

- **`Ingredient`** 1:n **`PantryItem`** (quantity, unit, best-before date)
- **`Recipe`** n:m **`Ingredient`** via **`RecipeIngredient`** (a join
  entity, not a plain `ManyToMany`, because it carries the required
  quantity). Recipes also have an optional cooking time and a **`Diet`**:
  omnivore, vegetarian or vegan, where vegan also counts as vegetarian.
- **`ShoppingList`** 1:n **`ShoppingListItem`**
- **`Quantity`** — a Doctrine Embeddable value object (amount + unit),
  backed by `bcmath` decimal strings rather than float, with its own unit
  conversion, addition, subtraction and coverage-ratio logic. See
  `backend/src/Domain/Measurement/Quantity.php`.
- **`PantryConsumer`** takes stock out (e.g. after cooking) from the
  soonest-expiring lots first. It is all-or-nothing: if anything is short,
  nothing changes.

### Recipe ranking

`RecipeRepository::findRankingCandidates()` is one DQL query that joins
`recipe_ingredient` to `pantry_item` and aggregates, per recipe, how many
required ingredients are present at all and the soonest best-before date
among them, and applies the hard filters (diet, maximum cooking time) so
excluded recipes are never scored. It deliberately does **not** do
unit-aware quantity math in SQL — converting "200 g" against "1 kg" is the `Quantity` value object's
job, not the database's. `RecipeRankingService` combines that coarse
candidate list with precise per-ingredient coverage (via
`PantryCoverageCalculator`) and scores each recipe as
`coverage × expiryUrgencyWeight`, where the weight goes up to +50% for
ingredients expiring within 7 days.

## API

| Method | Path | |
|---|---|---|
| GET | `/api` | Index: lists all endpoints |
| GET | `/api/ingredients` | List ingredients |
| POST | `/api/ingredients` | Create an ingredient |
| GET | `/api/pantry-items` | List pantry items, each with its expiry state |
| POST | `/api/pantry-items` | Add stock |
| DELETE | `/api/pantry-items/{id}` | Remove stock |
| POST | `/api/pantry-items/consume` | Use up stock, soonest-expiring first; all-or-nothing (`422` lists what's short) |
| GET | `/api/recipes` | List recipes |
| POST | `/api/recipes` | Create a recipe with its ingredients |
| GET | `/api/recipes/{id}` | One recipe |
| GET | `/api/recipes/ranked` | Recipes ranked against the current pantry; optional `?diet=vegetarian&maxMinutes=30` |
| POST | `/api/shopping-lists/generate` | Build a shopping list for one or more recipes |
| GET | `/api/shopping-lists/{id}` | One shopping list |
| POST | `/api/agent/runs` | Ask the Pantry Agent (`{"prompt": "..."}`); returns the run with its step timeline |
| GET | `/api/agent/runs/{id}` | One agent run |
| POST | `/api/agent/runs/{id}/approve` | Approve the proposed plan: creates its shopping list |
| POST | `/api/agent/runs/{id}/reject` | Reject the proposed plan |

Validation errors come back as `422` with
`{"error": {"message", "violations": [{"field", "message"}]}}`
(`backend/src/EventListener/ApiExceptionListener.php`).

## Pantry Agent

Ask in plain words, e.g. *"Plan 3 dinners, vegetarian, max 30 minutes,
use what expires first"*. The agent (Claude, through the Messages API)
calls the app's own read-only tools (pantry, ranking with filters, recipe
details) and proposes a plan. Nothing is written until you approve it;
approval generates the shopping list. Every model and tool call is stored
with tokens and latency. Design: [ADR 0007](docs/adr/0007-pantry-agent.md).

It's off by default. To enable it, put a key in `backend/.env.local`
(git-ignored):

```bash
ANTHROPIC_API_KEY=sk-ant-...
```

Tests never call the API: they script the model with `FakeLlmClient`.

## Architecture decisions

1. [Stack choice](docs/adr/0001-stack-choice.md): Symfony + React, not a JS-only stack
2. [`Quantity` as a value object](docs/adr/0002-quantity-value-object.md)
3. [Ranking split between DQL and the domain](docs/adr/0003-ranking-dql-and-domain-split.md)
4. [Docker Compose dev setup](docs/adr/0004-docker-compose-dev-setup.md)
5. [Hand-rolled API presenters](docs/adr/0005-hand-rolled-api-presenters.md)
6. [MUI for UI primitives](docs/adr/0006-mui-for-ui-primitives.md), with the app's own components on top
7. [Pantry Agent](docs/adr/0007-pantry-agent.md): an LLM plans, the deterministic core decides

Rules for AI coding agents working in this repo are in [`AGENTS.md`](AGENTS.md).

## License

[MIT](LICENSE)
