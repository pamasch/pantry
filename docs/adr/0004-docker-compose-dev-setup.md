# 4. Docker Compose: Symfony's built-in server and Vite's dev server, not php-fpm/nginx

## Status

Accepted

## Context

The brief asks for "docker compose for everything." There's a real
decision inside that: `docker compose up` could start a production-shaped
stack (php-fpm + nginx, a built frontend served as static files) or a
development-shaped one (a PHP dev server, Vite's dev server with HMR).

## Decision

The backend container runs `php -S 0.0.0.0:8080 -t public` (Symfony's
built-in server). The frontend container runs `npm run dev -- --host`
(Vite's dev server). Both bind-mount their source directory, so edits on
the host are picked up without rebuilding the image.

## Rationale

This is a project meant to be cloned and poked at - by an interviewer, or
by its own author revisiting it. `docker compose up` getting you a live,
editable app with HMR in under a minute is more useful here than a
production-accurate but static build. A php-fpm/nginx/built-frontend
setup is genuinely the right call for a deployed instance, but nothing
about this project is deployed.

## Consequences

- This is explicitly **not** how the app would be deployed. A production
  image would add an nginx (or Caddy) front end serving php-fpm over
  FastCGI with OPcache properly warmed, and the frontend would be a
  `npm run build` output served as static files (or from a CDN) rather
  than a running dev server. That split is called out in the Dockerfiles'
  own comments and in the README, not left implicit.
- PHP's built-in server handles **one request at a time**. That's fine
  for a CRUD API, but any long-lived response (Server-Sent Events, a
  slow external API call) blocks every other request until it finishes.
  A feature that needs one must either switch the backend to php-fpm or
  FrankenPHP, or use short polling instead.
- Images use Alpine bases and drop their build toolchains in the same
  layer (see the "Keep it lean" rules in `AGENTS.md`).
- The backend's `docker/entrypoint.sh` waits for the database over a
  plain TCP check (not a Doctrine command) before creating the database
  and running migrations - a Doctrine readiness check would need the
  database to already exist, which is exactly what hasn't happened yet on
  a first boot.
- The stack was first written in a sandbox without network access for
  `docker build`, so it was initially unverified. Update 2026-12-01: run
  end to end with Docker Desktop — `make up` starts all three services,
  and `make test` (36 backend + 19 frontend tests), `make lint` and the
  frontend build all pass inside the containers.
