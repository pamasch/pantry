# 3. Recipe ranking: a DQL candidate query, scored in the domain layer

## Status

Accepted

## Context

The brief asks for "a custom QueryBuilder/DQL that ranks recipes by
ingredient coverage, weighted by soonest expiry." The naive reading is
"write one query that returns recipes in ranked order." That's not
possible to do correctly in SQL here, because ranking by *coverage*
requires unit-aware quantity arithmetic (a recipe needing "1 kg" of flour
is satisfied by pantry lots of "600 g" + "500 g", which is 1100 g, i.e.
covered) — and that conversion logic is deliberately kept in the
`Quantity` value object (see [0002](0002-quantity-value-object.md)), not
duplicated as SQL `CASE` expressions.

## Decision

The ranking is split across two layers:

1. **`RecipeRepository::findRankingCandidates()`** — one DQL query, using
   `QueryBuilder`, that joins `recipe_ingredient` to `pantry_item` (via a
   `Join::WITH` condition on matching ingredient, not a mapped
   association) and aggregates per recipe: `COUNT(DISTINCT ...)` of
   required ingredients, a `CASE WHEN`-gated `COUNT(DISTINCT ...)` of
   ones present in the pantry *at all* (ignoring quantity), and
   `MIN(pi.bestBeforeDate)` as the soonest relevant expiry. This is the
   "custom QueryBuilder/DQL" the brief asks for, and it's genuinely doing
   work a loop over entities shouldn't: it's one query regardless of how
   many recipes or pantry items exist, and it's what decides which
   recipes are even worth re-hydrating as entities.
2. **`RecipeRankingService`**, using `PantryCoverageCalculator` — for the
   candidates the DQL query returned, computes the real, unit-aware
   coverage ratio per ingredient (summing every pantry lot, converting
   units), averages it into an overall coverage score, and multiplies by
   an expiry-urgency weight (up to +50% for ingredients expiring within 7
   days) derived from the DQL query's `soonestExpiry`.

## Rationale

Letting SQL do the "which recipes have at least some overlap with the
pantry, and when does the oldest relevant stock expire" filtering is a
legitimate, efficient use of the database. Letting SQL do "is 600g + 500g
of flour at least 1kg" is not — that's model logic masquerading as a
database concern, and it would have meant either duplicating
`Quantity`'s conversion table in SQL or writing something fragile with
`CASE WHEN unit = 'kg' THEN amount * 1000 ...`.

## Consequences

- `PantryCoverageCalculator` had to be extracted behind
  `PantryCoverageCalculatorInterface` so `RecipeRankingService` and
  `ShoppingListGenerator` could be unit-tested with a stub instead of a
  real database — PHPUnit refuses to mock a `final` class, and the
  class should stay `final` (it's not meant to be extended). The
  interface is a deliberate dependency-inversion seam, not a
  test-only workaround.
- `RecipeRankingService::rank()` still does `N+1`-shaped work after the
  DQL query (one `find()` and one coverage calculation per candidate
  recipe). For this project's scale that's fine and arguably clearer than
  the alternative; at a larger scale the natural next step would be
  batching those lookups, not pushing the quantity math into SQL.
