# 5. Hand-rolled `ApiPresenter`, not the Symfony Serializer, for API responses

## Status

Accepted

## Context

`symfony/serializer` is installed (it's what backs `#[MapRequestPayload]`
for decoding requests), and it could also normalize entities directly for
responses - either with serialization groups, or by exposing
`#[Groups(...)]`-annotated getters.

## Decision

Responses are built by `App\Presentation\ApiPresenter`: plain static
methods that take an entity (or a `RecipeRanking` domain object) and
return a plain array, which controllers wrap in a `JsonResponse`.

## Rationale

- Doctrine entity graphs have cycles (`Recipe` → `RecipeIngredient` →
  `Recipe`; `Ingredient` → `PantryItem` → `Ingredient`). Normalizing them
  directly means either serialization groups on every entity, a
  `#[Ignore]` on every back-reference, or a context flag per endpoint -
  all of it metadata that only exists to compensate for the normalizer,
  not to express anything about the domain.
- `ApiPresenter` makes the wire format a reviewable, versionable piece of
  code (`ApiPresenter::recipeRanking()` is *the* place that decides a
  ranking response includes `isFullyAvailable` and rounds `score` to 4
  decimals) instead of an emergent property of which groups are attached
  where.
- The response shape and the entity shape are allowed to diverge on
  purpose - `RecipeRanking` isn't an entity at all, it's a value object
  `RecipeRankingService` builds per request, and `ApiPresenter` presents
  it exactly like any entity.

## Consequences

- Adding a field to an API response means adding a line to the relevant
  presenter method, not adding a `#[Groups]` attribute somewhere in an
  entity and hoping the right group is attached to the right
  `normalize()` call. More explicit, more lines.
- `symfony/serializer` is still a real dependency, doing real work, on the
  request side: `#[MapRequestPayload]` uses it (with `property-info`) to
  denormalize JSON into the `Dto\Request\*` classes, including backed-enum
  properties like `Unit` and nested arrays of DTOs like
  `CreateRecipeRequest::$ingredients`.
