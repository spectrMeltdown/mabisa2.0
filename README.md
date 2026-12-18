## MABISA 2.0

This is a remake of MABISA (Mabilisang Aksyon Barangay Information System of Aloran). A full-stack web app designed to help the secretaries of the municipal of Aloran to easily submit their SGLGB documents to the DILG of Aloran.

Note that the databases synced here are safe for public use as they contain mock/fake or publicly available data (real database is secure on server).

## Requirements

- Docker with the Compose plugin (the app and the database run in containers)
- PHP 8.2 (pinned in `.mise.toml`; the code needs PHP 8.0+) - only when the app is run outside of a container
- Node 22 (only needed for the asset tooling in `tools/`)

## The environments

Every stage runs containerized. The compose files build on one base file, so
only the differences live in the file of the stage:

| File                 | What it is                                              |
| -------------------- | ------------------------------------------------------- |
| `compose.yaml`       | the base: the app and the database, nothing stage specific |
| `compose.dev.yaml`   | development: the code is mounted, the ports are published |
| `compose.uat.yaml`   | testing: its own project, its own database and volumes   |
| `compose.prod.yaml`  | production: no published database, restart always        |

The stages live next to each other on one host; each one has its own project
name, its own database and its own volumes, so they cannot disturb each other.

### Development

```sh
# 1. the environment file of the stage
cp .env.example .env.dev

# 2. start the app and the database
docker compose --env-file .env.dev -f compose.yaml -f compose.dev.yaml up -d

# 3. the first super admin account (the password is printed once)
docker compose --env-file .env.dev -f compose.yaml -f compose.dev.yaml \
  exec web php tools/create_admin.php
```

The app is then at <http://127.0.0.1:8080>, the database at
`127.0.0.1:3306`. The schema and the reference data are loaded on the first
start.

The code is mounted into the container, so a change is picked up right away.
To run the app outside of a container instead (for example with the built-in
server of PHP), use the old way:

```sh
cp .env.example .env
docker compose --env-file .env -f compose.yaml -f compose.dev.yaml up -d db
php -S 0.0.0.0:8000 tools/router.php
```

### Testing and production

```sh
cp .env.example .env.uat     # or .env.prod
chmod 600 .env.uat
docker compose --env-file .env.uat -f compose.yaml -f compose.uat.yaml up -d
```

The environment file holds the secrets of the stage and stays on the server.
The database of a stage is not published; the app is reachable on
`127.0.0.1`, where a reverse proxy in front of it is the way in from the
internet. See `docs/deployment.md` for the whole procedure.

## Database configuration

`core/db/db.php` reads `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS`
from the environment. Missing values are a hard error: the app never falls
back to a default credential. A variable that is already in the environment
wins over the `.env` file, so the compose files can set it.

To reset the database of the development environment from scratch:

```sh
docker compose --env-file .env.dev -f compose.yaml -f compose.dev.yaml down -v
docker compose --env-file .env.dev -f compose.yaml -f compose.dev.yaml up -d
```

### Migrations

`database/migrations/` holds the changes of the database. `tools/migrate.php`
applies the ones that are missing and tracks what ran in the table
`schema_migrations`:

```sh
docker compose --env-file .env.prod -f compose.yaml -f compose.prod.yaml \
  exec web php tools/migrate.php --status    # what ran, what is missing
docker compose --env-file .env.prod -f compose.yaml -f compose.prod.yaml \
  exec web php tools/migrate.php             # apply the missing ones
```

`database/schema.sql` is the result of every migration, so a fresh database
starts with them all applied.

## Testing

`tools/smoke_test.php` drives the running app over HTTP and checks the
database afterwards. It covers the unauthenticated surface, the login, every
admin page, the write paths and the permission matrix:

```sh
# the app and the database have to be running
SMOKE_URL=http://127.0.0.1:8080 SMOKE_ADMIN_PASSWORD=... php tools/smoke_test.php
```

The password is the one from `php tools/create_admin.php`. The script exits
with 1 when a check fails.

The GitHub workflow in `.github/workflows/ci.yml` runs the same script on every
push and pull request: it lints all PHP and JavaScript files, checks the
compose files of the stages, builds the image, starts the database, creates an
admin account and runs the smoke test.

## Project layout

| Path         | Contents                                                       |
| ------------ | -------------------------------------------------------------- |
| `app/Admin`  | Admin pages and the `api/` endpoints they call                 |
| `app/api`    | JSON endpoints used by the browser                              |
| `core/`      | Shared code: `core/db` (PDO setup), `core/common` (sessions, permissions, paths, mailer, logger) |
| `assets/`    | CSS, JS, images and vendored libraries                         |
| `database/`  | Canonical schema (`schema.sql`), reference data (`seed*.sql`) and `migrations/` |
| `docs/`      | Requirements, backlog, deployment guide and reference notes     |
| `docker/`    | The Apache configuration of the app                             |
| `tools/`     | Dev tooling: dev server router, admin bootstrap script, migrations, backups |
