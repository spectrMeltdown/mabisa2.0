# Backlog archive

Closed items, newest first. The open work lives in `docs/backlog.md`.

Each entry keeps its id (ids are never reused), the type, the date it was
closed, the commit that closed it and the outcome in one or two lines. The
longer story stays in the git history.

---

### BL-028 — Container data lifecycle: migrations, uploads, logs, backups

- **Type:** chore
- **Closed:** 2026-12-18 · `7c01090`
- **Outcome:** `tools/migrate.php` applies the migrations of
  `database/migrations/` and tracks them in `schema_migrations` (the schema of
  `database/schema.sql` already contains them, so a fresh database starts
  with them applied). `tools/backup_db.sh` and `tools/restore_db.sh` dump and
  restore the database of a stage; the restore takes a dump of the current
  state first. The uploaded files and the log file live in volumes that
  survive a restart of the containers.

### BL-027 — Containerize the app and split compose into dev / UAT / prod

- **Type:** chore
- **Closed:** 2026-12-18 · `250cd8b`, `5dd263e`
- **Outcome:** The app runs in an Apache/PHP image (`Dockerfile`,
  `docker/apache-vhost.conf`) and `compose.yaml` is the base for the three
  stages: `compose.dev.yaml` (the code is mounted, the ports are published),
  `compose.uat.yaml` and `compose.prod.yaml` (their own project, database and
  volumes, no published database, the secrets required from the environment
  file of the stage). `docs/deployment.md` describes the procedure.

### BL-026 — Fix the DataTables core script path

- **Type:** fix
- **Closed:** 2026-12-18 · `ee22da1`
- **Outcome:** `common/head.php` loaded `jquery.datatables.min.js`, but the
  file is `jquery.dataTables.min.js`. On a case sensitive file system the
  request failed with a 404 and the DataTables integration threw an error.

### BL-025 — Fix the asset delivery of the dev server

- **Type:** fix
- **Closed:** 2026-12-18 · `7d2d2c8`, `ef88c49`
- **Outcome:** `tools/router.php` took the content type from
  `mime_content_type()`, which reports `text/plain` for css and js on some
  systems - a browser refuses such a stylesheet, so the app looked unstyled.
  The router now maps the common extensions, serves the favicon for
  `/favicon.ico` and the web app manifest exists.

### BL-024 — Fix the PHP warning output on the pages

- **Type:** fix
- **Closed:** 2026-12-18 · `65d46e5`, `3d84547`, `419a4a7`
- **Outcome:** The no-cache headers go out with the bootstrap, before the
  first output; the PHP session is started once; the empty criteria row is
  guarded; the title fallback works again. The pages no longer print a
  single warning, and the smoke test fails on one from now on.

### BL-019 — Production logging cleanup

- **Type:** chore
- **Closed:** 2026-12-18 · `2cb6eb2`, `5c438d9`, `3089ba5`, `ebb5ebf`, `d3977af`, `9eaffcd`, `762b78a`
- **Outcome:** The app logs on levels now (`core/common/logger.php`):
  `LOG_LEVEL` sets the verbosity and wins over `APP_ENV`, which only picks
  the default (`debug` in development, `warning` in production). The entries
  go to the error log of the server, or to the file in `LOG_FILE`; the dev
  router refuses to serve the log files. The pages no longer print the
  details of an exception to the browser, the debug leftovers (`print_r`,
  `JSON_PRETTY_PRINT`, the commented out statements) are gone and the smoke
  test fails on a warning.

### BL-018 — Continuous integration

- **Type:** ci
- **Closed:** 2026-12-18 · `b23c639`
- **Outcome:** `.github/workflows/ci.yml` lints every PHP file (`php -l`) and
  every JavaScript file (`node --check`), then boots the database with
  `docker compose`, creates an admin account and runs `tools/smoke_test.php`
  (54 checks: the unauthenticated surface, the login, every admin page, the
  write paths and the permission matrix).

### BL-016 — Account recovery (forgot password)

- **Type:** feat
- **Closed:** 2026-12-14 · `7c98546`
- **Outcome:** A single use code is mailed through Brevo, stored as a hash and
  valid for 15 minutes. The answer never reveals whether an address is
  registered. The manual deployment steps moved to BL-023.

### BL-015 — Announcements (dashboard + critical banner)

- **Type:** feat
- **Closed:** 2026-12-14 · `14335be`, `5674f8a`, `e0d275f`
- **Outcome:** "general" announcements are listed on the dashboard, "critical"
  ones in the banner above the topbar (polled every minute). Only the super
  admin may manage them.

### BL-013 — Rewrite README with dev setup

- **Type:** docs
- **Closed:** 2026-12-14 · `e93bd69`, `00c21c7`
- **Outcome:** The README documents the setup, the layout, the configuration
  and the authentication.

### BL-010 — Security cleanup

- **Type:** fix
- **Closed:** 2026-12-14 · `dece23a`
- **Outcome:** The debug script, the hardcoded default password and the
  hardcoded phone numbers are gone. `writeLog` is a no-op in production.

### BL-008 — Restructure to group-by-type layout (option B)

- **Type:** refactor
- **Closed:** 2026-12-14 · `15202a8`
- **Outcome:** `app/` (Admin + api), `core/` (db, common, TCPDF), `assets/`,
  `database/`, `docs/`, `tools/`.

### BL-007 — Install deps and verify app runs

- **Type:** chore
- **Closed:** 2026-12-14
- **Outcome:** `docker compose up -d`, `php tools/create_admin.php` and
  `php -S 0.0.0.0:8000 tools/router.php` give a working environment. The
  login, the dashboard, the users, the roles, the criteria and the
  announcements pages are verified.

### BL-006 — Move DB credentials to env/config

- **Type:** chore
- **Closed:** 2026-12-14 · `4d999d7`
- **Outcome:** `core/db/db.php` reads `DB_*` from the environment and fails
  loudly when a value is missing - there is no fallback credential.

### BL-005 — Canonical database schema + Docker MySQL

- **Type:** chore
- **Closed:** 2026-12-14 · `4d999d7`, `9a20198`, `0a4fe8e`
- **Outcome:** `database/schema.sql` is the canonical schema, `seed.sql` and
  `seed_criteria.sql` hold the reference data and `docker-compose.yml` starts
  MariaDB 10.11 with everything applied on first boot. The schema was aligned
  with the production database.

### BL-004 — Pin toolchain with mise

- **Type:** chore
- **Closed:** 2026-12-14 · `8e0f873`
- **Outcome:** `.mise.toml` pins PHP 8.2.33, Node 22.23.1 and Composer 2.8.12.

### BL-003 — Verify nested TODO repo does not conflict

- **Type:** chore
- **Closed:** 2026-12-14 · `12dc60d`
- **Outcome:** `TODO/` and `.cursor/` are git ignored, the separate TODO
  repository is no longer used; the items live in `docs/backlog.md`.

### BL-002 — Purge sensitive data from git history

- **Type:** chore
- **Closed:** 2026-12-14 (history rewrite, no commit)
- **Outcome:** `git filter-repo --invert-paths` removed `db/`,
  `documentation/`, `Admin/files/`, `manual.zip`, `mabisa.sql`,
  `mabisa_orig.zip` and `maintenance_area/db.php` from the history of this
  repository and of `badiang/mabisa2.0`; verified with fresh clones. The fork
  was deleted and re-created as a standalone repository, and pushing to
  `badiang` is blocked locally (the `upstream` remote has no push url and a
  `pre-push` hook refuses it). The remaining manual steps are in BL-023.

### BL-001 — Quarantine sensitive data

- **Type:** chore
- **Closed:** 2026-09-18 · `9349ac2`
- **Outcome:** The sensitive dumps were moved into a top level `sensitive/`
  folder (git ignored and blocked by the dev router). A copy of every blob
  that was removed from the history lives in `sensitive/history/`.
