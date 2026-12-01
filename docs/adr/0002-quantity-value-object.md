# 2. `Quantity` as a Doctrine Embeddable backed by bcmath, not a float column

## Status

Accepted

## Context

Every amount in the domain (pantry stock, a recipe's required ingredient,
a shopping-list line) is an amount *with a unit* — "250 g", "2 pcs", "1.5
l" — and those amounts get converted (kg ↔ g), summed (several pantry lots
of the same ingredient) and compared (does the pantry cover what a recipe
needs) throughout the app. The brief specifically asks for this to be
modeled as "a Quantity value object as a Doctrine Embeddable with unit
conversion," rather than a bare numeric column plus a string unit column
handled ad hoc wherever it's used.

## Decision

`Quantity` (`backend/src/Domain/Measurement/Quantity.php`) is a Doctrine
`#[ORM\Embeddable]`: an amount (stored as a `bcmath` decimal string,
column type `string`) and a `Unit` backed enum (also stored as a string,
via Doctrine's `enumType` column option). It has no identity of its own
and is always owned by exactly one `PantryItem`, `RecipeIngredient` or
`ShoppingListItem` via `#[ORM\Embedded]`.

It exposes `convertTo()`, `add()`, `subtract()`, `coverageRatio()` and
`isSatisfiedBy()` — all unit-aware, all rejecting (via
`IncompatibleUnitsException`) an attempt to mix dimensions (you cannot add
"200 g" to "1 l").

Amounts are `bcmath` strings, not `float`. A `float` would drift after
repeated conversions and additions (summing three pantry lots, each
converted into the recipe's unit, is three conversions and two additions
before a single coverage ratio is computed) — `bcmath` keeps every
operation exact to a fixed scale instead.

## Rationale

An embeddable, rather than a plain `amount`/`unit` pair of columns handled
by whichever entity happens to need them, means the conversion and
arithmetic logic lives in exactly one place and is reused by
`PantryItem::consume()`, `PantryCoverageCalculator`, and
`ShoppingListGenerator` identically. It also means the mapping config
(`doctrine.yaml`) and the 17 unit tests in
`tests/Unit/Domain/Measurement/QuantityTest.php` only have to exist once.

## Consequences

- Doctrine's attribute mapping driver only scans the directory configured
  for entities by default (`src/Entity`); `Quantity` lives in
  `src/Domain/Measurement`, so `doctrine.yaml` needs a second `mappings`
  entry pointing at that directory. Easy to miss — `doctrine:schema:validate`
  is what catches it if a future embeddable's directory isn't registered.
- `bcmath` must be installed (`php8.3-bcmath` or the extension built into
  the Docker image). It isn't part of a default PHP CLI build on every
  distro, including the one this project's build container happened to
  use.
- Amounts round-trip as strings (`"1.500"`, not `1.5`) at the API
  boundary, by design — the presenter does not cast them to `float`,
  which would reintroduce the precision problem on the client side. The
  frontend casts to `Number` only for display.
