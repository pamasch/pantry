# AGENTS.md

Rules for any AI coding agent working in this repo (Claude Code reads it via `CLAUDE.md`). The reasoning behind each choice is in `docs/adr/`.

## Stack — no substitutions

A portfolio project; the stack is fixed. Don't swap a piece for something "simpler" or "easier to test" — if a task seems to need that (SQLite for tests, another UI library), fix the real blocker instead.

- **Frontend:** React + TypeScript + Vite, MUI for UI primitives ([ADR 0006](docs/adr/0006-mui-for-ui-primitives.md)). No other UI or CSS framework, no Next.js or other server layer.
- **Backend:** Symfony 7.4 LTS API.
- **Database:** MariaDB + Doctrine ORM; every schema change is a Doctrine migration.
- **Runtime:** Docker Compose, driven through the `Makefile` (`make up`, `make test`, …).

## Backend conventions

- **Value objects over primitives.** Quantities are `App\Domain\Measurement\Quantity` (Doctrine Embeddable, `bcmath` strings, never float). Any new unit-bearing field uses it.
- **Requests are DTOs** under `src/Dto/Request`, mapped with `#[MapRequestPayload]` / `#[MapQueryString(validationFailedStatusCode: 422)]`. Controllers never hydrate entities from raw request data.
- **Responses go through `App\Presentation\ApiPresenter`**, not the Serializer. No `#[Groups]` on entities ([ADR 0005](docs/adr/0005-hand-rolled-api-presenters.md)).
- **Ranking is split** ([ADR 0003](docs/adr/0003-ranking-dql-and-domain-split.md)): `RecipeRepository::findRankingCandidates()` does coarse work and hard filters (diet, cooking time) in DQL; `RecipeRankingService` + `PantryCoverageCalculator` do unit-aware scoring in PHP. No quantity math in SQL.
- **Stock leaves the pantry only through `PantryConsumer`**: soonest-expiring lots first, all-or-nothing.
- **Pantry Agent** ([ADR 0007](docs/adr/0007-pantry-agent.md)): tools in `AgentToolbox` only wrap existing services and validate model input like any request; anything with a side effect is a proposal a person approves. Guardrails (allowlist, step limit, token budget) stay in `AgentService`, not the prompt. Only `AnthropicLlmClient` touches the SDK; tests script `FakeLlmClient` and never call the API.
- **Services that get mocked depend on an interface** (e.g. `PantryCoverageCalculatorInterface`); PHPUnit can't double a `final` class.

## Frontend conventions

- **Own components on top of MUI.** `DataTable<T>`, `ExpiryBadge` and `RecipeCard` hold the app's logic and are built from MUI parts — don't replace them with MUI equivalents (no `DataGrid`).
- **Styling:** the theme in `src/theme.ts` plus `sx`. No CSS Modules, no other stylesheets. Colors come from the theme palette, never hard-coded in components.
- **Dark mode** is MUI's color schemes (`data-theme` on `<html>`, stored as `pantry:theme`), toggled via `useColorScheme`.
- **Reuse the generics:** `DataTable<T>`, `useApi<T>` / `useMutation`. Extend them; don't write a second table or fetch hook.
- Component tests render through `renderWithTheme` (`src/test/render.tsx`).

## Keep it lean — always

Size is checked on every change, not cleaned up later.

- **No dependency for a trivial need** (a few icons, one helper, one component) — inline it, as the theme toggle's icons are. Justify every new dependency in its commit message.
- **Bundle:** compare `npm run build` sizes before/after. Import MUI per module (`@mui/material/Button`, never `@mui/material`), lazy-load views not on the first screen (as `RecipesPage` is), and treat Vite's 500 kB chunk warning as a failure.
- **Docker images:** Alpine bases; build toolchains added and removed in the same `RUN`; package caches cleared in the layer that filled them; `.dockerignore` kept current. Check `docker images` after Dockerfile changes.
- **Report numbers** (gzip bundle size, image size) before/after, not "optimized".

## Tests

- `make test` runs both suites inside the containers (start them with `make up`); `make test-backend` / `make test-frontend` run one. Dependencies live in the containers, so don't run `phpunit`/`npm` on the host.
- Backend tests use a real MariaDB (`pantry_test`, rolled back per test by `dama/doctrine-test-bundle`). Never switch to SQLite or an in-memory DB.
- `make lint` runs PHPStan (level 9), PHP CS Fixer and Prettier checks, oxlint and the container lint; `make fmt` formats everything. Fix PHPStan findings rather than adding them to a baseline or ignore list.
- Both suites and `make lint` must pass before a commit. Iterate on the relevant suite; run everything before calling a change done.

## Git

- Small thematic commits: a feature, then its tests in the next commit. Prefixes: `feat`, `fix`, `test`, `chore`, `docs`.
- `git add` specific paths, never `git add .` / `-A`. Feature work goes on a branch, not `main`.
- **Never `git push`** unless the user says to push in that conversation. "Looks good", "commit that" or a finished task don't count.
