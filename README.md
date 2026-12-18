## MABISA 2.0

This is a remake of MABISA (Mabilisang Aksyon Barangay Information System of Aloran). A full-stack web app designed to help the secretaries of the municipal of Aloran to easily submit their SGLGB documents to the DILG of Aloran.

Note that the databases synced here are safe for public use as they contain mock/fake or publicly available data (real database is secure on server).

## Requirements

- PHP 8.2 (pinned in `.mise.toml`; the code needs PHP 8.0+)
- MariaDB 10.11 (provided by the Docker Compose file)
- Node 22 (only needed for the asset tooling in `tools/`)

## Local setup

```sh
# 1. Install the pinned toolchain (optional, if you use mise)
mise install

# 2. Create your local environment file
cp .env.example .env

# 3. Start the database (schema and seed are applied on first boot)
docker compose up -d

# 4. Create the first super admin account
#    The password is generated locally and printed once.
php tools/create_admin.php

# 5. Serve the app
php -S 0.0.0.0:8000 tools/router.php
```

The app is then available at <http://localhost:8000/mabisa2.0/>.

`tools/router.php` serves the app under the `/mabisa2.0` prefix so the absolute
paths used by the redirects and the asset links resolve the same way they do on
the Apache deployment.

### Database configuration

`core/db/db.php` reads `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS`
from the environment (`.env`). Missing values are a hard error: the app never
falls back to a default credential.

To reset the database from scratch:

```sh
docker compose down -v && docker compose up -d
```

## Testing

`tools/smoke_test.php` drives the running app over HTTP and checks the
database afterwards. It covers the unauthenticated surface, the login, every
admin page, the write paths and the permission matrix:

```sh
# the app and the database have to be running
php -S 0.0.0.0:8000 tools/router.php &
SMOKE_ADMIN_PASSWORD=... php tools/smoke_test.php
```

The password is the one from `php tools/create_admin.php`. The script exits
with 1 when a check fails.

The GitHub workflow in `.github/workflows/ci.yml` runs the same script on every
push and pull request: it lints all PHP and JavaScript files, starts the
database with `docker compose`, creates an admin account and runs the smoke
test.

## Project layout

| Path         | Contents                                                       |
| ------------ | -------------------------------------------------------------- |
| `app/Admin`  | Admin pages and the `api/` endpoints they call                 |
| `app/api`    | JSON endpoints used by the browser                              |
| `core/`      | Shared code: `core/db` (PDO setup), `core/common` (sessions, permissions, paths, mailer) |
| `assets/`    | CSS, JS, images and vendored libraries                         |
| `database/`  | Canonical schema (`schema.sql`), reference data (`seed*.sql`) and `migrations/` |
| `docs/`      | Requirements, backlog and reference notes                       |
| `tools/`     | Dev tooling: dev server router, admin bootstrap script, assets  |

## Configuration

All settings come from the environment (`.env`):

| Variable         | Required | Purpose                                                  |
| ---------------- | -------- | -------------------------------------------------------- |
| `APP_ENV`        | no       | `development` (default) or `production`. In production the error display is off and the error handling is stricter. |
| `DB_HOST` `DB_PORT` `DB_NAME` `DB_USER` `DB_PASS` | yes | The database connection. A missing value stops the app. |
| `LOG_LEVEL`      | no       | The verbosity of the log: `debug`, `info`, `warning`, `error` or `off`. Empty means the default of `APP_ENV`: `debug` in development, `warning` in production. An explicit value always wins, also in production. |
| `LOG_FILE`       | no       | Where the log goes. Empty writes to the error log of the server; a path writes to that file instead. Keep it outside the web root. |
| `BREVO_API_KEY`  | for the account recovery | The Brevo (Sendinblue) API key for the recovery emails. |
| `MAIL_FROM_EMAIL` `MAIL_FROM_NAME` | no | The sender of the recovery emails. Without them the default sender of the Brevo account is used. |
| `APP_BASE_PATH`  | no | The path the app is served under. It is detected automatically; set it when the app runs behind a proxy. |

### Logging

The entries are one line each:

```
[2026-12-18 14:00:00] [WARNING] something happened {"user":7}
```

`core/common/logger.php` writes them to the error log of the server, or to the
file in `LOG_FILE`. The levels are `debug`, `info`, `warning` and `error`;
`LOG_LEVEL=off` turns the logging off.

## Authentication

The browser holds a random session token (`mabisa_session`); the database only
stores its hash. The token is sent as `HttpOnly` + `SameSite=Strict` cookie and
is marked `secure` when the request arrives over HTTPS. Every endpoint in
`app/api/` requires a valid session and the matching permission - the buttons
in the pages are only the visible part of that check.

See `docs/backlog.md` (BL-014) for the discussion about moving to JWT or
OAuth2/OIDC.

## Documentation

- `docs/req.md` - requirements for the role and user flows
- `docs/backlog.md` - the open work, grouped by topic
- `docs/backlog-archive.md` - the items that are finished, with the commit that closed them
