# CLAUDE.md

Guidelines for any AI agent (Claude or otherwise) working in this repo. Read this before making changes.

## Stack — no substitutions

This is a portfolio project. The stack is fixed; do not swap any part of it for something "simpler" or "easier to test":

- Frontend: React + TypeScript + CSS Modules, built with Vite. No UI framework (no MUI, Chakra, Tailwind, etc).
- Backend: Symfony (7.4 LTS), request DTOs via `#[MapRequestPayload]`.
- Database: MariaDB + Doctrine ORM, schema changes go through Doctrine Migrations.
- Everything runs via `docker compose up`.

If a task seems to need a substitution (e.g. SQLite for tests, a UI library for a form), it doesn't — fix the real blocker instead. See `docs/adr/` for why each piece was chosen.

## Architecture conventions

- **Value objects over primitives.** Quantities are `App\Domain\Measurement\Quantity`, a Doctrine Embeddable backed by `bcmath` strings, not a float column. Any new unit-bearing field uses it.
- **API responses go through `App\Presentation\ApiPresenter`**, not the Symfony Serializer. Add a method there when a new entity needs to appear in a response — don't add `#[Groups]` attributes to entities. See `docs/adr/0005-hand-rolled-api-presenters.md`.
- **Request validation is DTOs under `src/Dto/Request`**, validated via `#[MapRequestPayload]`. Controllers take a DTO, never raw entity hydration from request data.
- **Ranking logic is split**: a DQL candidate query (`RecipeRepository::findRankingCandidates()`) does coarse filtering in SQL; `RecipeRankingService` + `PantryCoverageCalculator` do the unit-aware scoring in PHP. Don't move quantity math into SQL. See `docs/adr/0003-ranking-dql-and-domain-split.md`.
- **Mock-friendly services depend on an interface, not a concrete `final` class** (e.g. `PantryCoverageCalculatorInterface`) — PHPUnit can't double a `final` class, and the interface is a real dependency-inversion seam, not just test scaffolding.
- **No CSS-in-JS, no global stylesheets beyond `index.css` theme tokens.** Every component gets a co-located `.module.css`. Theming is CSS custom properties, switched via `data-theme` / `prefers-color-scheme`.
- **Generics for reusable frontend pieces**: `DataTable<T>`, `useApi<T>` / `useMutation<TArgs, TResult>`. Don't duplicate a table or fetch hook — extend the generic one.

## Keep it lean — always

Size is checked on every change, not cleaned up later. Before calling a change done:

- **No dependency for a trivial need.** Don't add a package for a few icons, one helper, or one component — inline it (e.g. the theme toggle's icons are inline SVG paths, not `@mui/icons-material`). Every new dependency must be justified in the commit message.
- **Frontend bundle:** run `npm run build` and compare the `dist/` sizes with the previous build. Import per module (`@mui/material/Button`, never the barrel `@mui/material`), lazy-load views that aren't on the first screen (`React.lazy`, as `RecipesPage` is), and treat Vite's "chunk larger than 500 kB" warning as a failure to fix, not to silence.
- **Docker images:** Alpine bases; build toolchains installed and removed in the same `RUN` layer (`apk add --virtual .build-deps … && apk del .build-deps`); package-manager caches cleared in the layer that filled them (`composer clear-cache`, `npm cache clean --force`); anything not needed at build time listed in `.dockerignore`. Check with `docker images` after changing a Dockerfile.
- **Report the numbers.** When a change affects size, state before/after (bundle gzip size, image size) rather than "optimized".

## Running tests

- Backend: `cd backend && php bin/phpunit` — runs against a real MariaDB (configured in `.env.test`), rolled back per test by `dama/doctrine-test-bundle`. Do not switch this to SQLite or an in-memory DB.
- Frontend: `cd frontend && npm run test` — Vitest + React Testing Library.
- Both must pass before a commit. Run only the relevant suite while iterating; run both before calling a change done.

## Commit style

- Small, thematic commits: one feature per commit, its tests as a separate commit right after. Not one commit per file, not one giant commit.
- Prefix: `feat`, `fix`, `test`, `chore`, `docs`.
- `git add` specific paths, never `git add .` / `git add -A`.

## Never push without explicit sign-off

Do not run `git push` on this repo unless the user explicitly says to push, in that exact conversation. Committing locally is expected and fine; pushing is not implied by "looks good," "commit that," or finishing a task. If in doubt, ask before pushing.
