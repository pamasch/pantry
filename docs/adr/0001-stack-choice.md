# 1. Stack choice: Symfony + React, not a JS-only or BaaS stack

## Status

Accepted. The "no UI component library" point is superseded by
[0006](0006-mui-for-ui-primitives.md).

## Context

This is a portfolio project, built to be walked through in a job
interview. The choice of stack matters more than it would for a real
product: it needs to demonstrate specific, hireable skills rather than
just working.

## Decision

- **Backend:** Symfony 7.4 (LTS), a hand-rolled API (controllers + DTOs
  via `#[MapRequestPayload]`), not API Platform.
- **ORM:** Doctrine, with migrations, not a query builder like a raw PDO
  layer.
- **Database:** MariaDB, not SQLite or Postgres.
- **Frontend:** React + TypeScript + CSS Modules via Vite, no UI
  component library (MUI, Chakra, etc.), no state-management library.

## Rationale

- A PHP/Symfony backend next to a React frontend shows two separate,
  substantial skill sets, rather than one language end to end. For an
  interview, "I built the backend and the frontend, and here's why they
  talk to each other the way they do" is a more interesting conversation
  than a single-stack CRUD app.
- API Platform would have generated most of the interesting backend code
  away. Writing controllers and DTOs by hand is more code, but it's the
  code an interviewer actually wants to see: validation, serialization,
  error handling, and request/response shaping are all explicit and
  explainable.
- No UI library means every piece of UI (the `DataTable<T>`, the expiry
  traffic light, the theme switch) had to be built and is worth talking
  about. A MUI `<DataGrid>` would have made the pantry table trivial and
  said nothing about the author's CSS or component-API skills.
- MariaDB over SQLite: the brief's value-object and query requirements
  (DQL aggregates, `bcmath`-backed embeddables) are meant to be
  demonstrated against a real relational engine, not an in-memory one that
  would quietly accept things a production database wouldn't.

## Consequences

- More code to write and maintain than API Platform or a UI library would
  have required - accepted, since more of that code is visible, authored
  work rather than generated boilerplate.
- The project needs a running MariaDB instance for both development and
  tests (see [0004](0004-docker-compose-dev-setup.md)), rather than a
  zero-setup SQLite file.
