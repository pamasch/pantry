# 6. MUI for UI primitives, own components on top

## Status

Accepted. Supersedes the "no UI component library" part of
[0001](0001-stack-choice.md).

## Context

0001 ruled out a UI library so that every piece of UI would be authored
work. In practice most of that work was restyling buttons, inputs and
selects, which says little in an interview. MUI is also what many React
job postings name, so experience with it is worth showing directly.

## Decision

- Use **MUI** (`@mui/material`) for the theme, layout, form controls,
  buttons, chips, cards, tabs and table primitives.
- Keep the components that carry the app's own logic as **our own
  components built from MUI parts**, not swapped for MUI equivalents:
  - `DataTable<T>`: the typed column API stays; MUI only renders the
    `<Table>` cells. No MUI `DataGrid`.
  - `ExpiryBadge`: the traffic-light mapping is a lookup from expiry
    state to theme color, rendered as a `Chip`.
  - `RecipeCard`: the ready/partial/missing state is still derived
    here and drives the card's accent border.
- **Theming and dark mode** move to MUI's CSS-variable color schemes
  (`src/theme.ts`). It uses the same `data-theme` attribute on `<html>`
  and the same `pantry:theme` storage key as the old hand-written
  `useTheme` hook, which is now deleted.
- **A deliberately light look:** shadows are switched off globally,
  surfaces are outlined rather than raised, and controls default to
  small. These overrides are set once in the theme rather than in each
  component.
- CSS Modules are removed; component styling is done with `sx`.

## Consequences

- The gzipped JS for the first screen grows from about 73 kB to about
  154 kB. The Recipes tab is lazy-loaded (+6 kB on first visit), and the
  two icons are inline SVG rather than `@mui/icons-material`.
- Less hand-written CSS to maintain, and a consistent accessible baseline
  (focus states, select menus, labels) at no extra cost.
- Component tests render inside the app theme (`src/test/render.tsx`),
  because `sx` callbacks read theme values.
