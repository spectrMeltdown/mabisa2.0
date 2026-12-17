# Backlog

Status legend: `done` · `in progress` · `open` · `deferred` · `won't do`

## P0 — Security / data disposal

### BL-001 — Quarantine sensitive data

- **Status:** done
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** The sensitive dumps were moved into a top level `sensitive/` folder
  (git ignored, and blocked by the dev router). A copy of every sensitive blob
  that was removed from the history now lives in `sensitive/history/`.

### BL-002 — Purge sensitive data from git history

- **Status:** done
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** `git filter-repo --invert-paths` removed `db/`, `documentation/`,
  `Admin/files/`, `manual.zip`, `mabisa.sql`, `mabisa_orig.zip` and
  `maintenance_area/db.php` from the history of both the fork and the
  upstream repository. Verified with fresh clones: no sensitive path is left in
  any tree or in any commit.
  - The fork was deleted and re-created as a standalone repository
    (`spectrMeltdown/mabisa2.0`), so it is no longer part of the fork network
    of `badiang/mabisa2.0`. Pushing to `badiang` is blocked locally: the
    `upstream` remote has no push url and a `pre-push` hook refuses it.
  - **Still open:** the passwords of the accounts that were in the dumps should
    be reset on the live system, and GitHub may still serve the old objects by
    commit id until they are collected.
  - The branch `1.1.0` is kept on purpose: it is the snapshot of the code
    before the restructure into `app/`, `core/`, `assets/`, `tools/` and
    `docs/`. It is read-only history - do not merge it and do not delete it.

### BL-003 — Verify nested TODO repo does not conflict

- **Status:** done
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** `TODO/` and `.cursor/` are git ignored, the separate TODO repository
  is no longer used; the items live in this file.

## P1 — Get the project running

### BL-004 — Pin toolchain with mise

- **Status:** done
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** `.mise.toml` pins PHP 8.2.33, Node 22.23.1 and Composer 2.8.12.

### BL-005 — Canonical database schema + Docker MySQL

- **Status:** done
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** `database/schema.sql` is the canonical schema, `database/seed.sql`
  and `database/seed_criteria.sql` hold the reference data and
  `docker-compose.yml` starts MariaDB 10.11 with everything applied on first
  boot. The schema was aligned with the production database (BL-014).

### BL-006 — Move DB credentials to env/config

- **Status:** done
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** `core/db/db.php` reads `DB_*` from the environment and fails
  loudly when a value is missing - there is no fallback credential anymore.

### BL-007 — Install deps and verify app runs

- **Status:** done
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** `docker compose up -d`, `php tools/create_admin.php` and
  `php -S 0.0.0.0:8000 tools/router.php` give a working environment. The login,
  the dashboard, the users, the roles, the criteria and the announcements pages
  are verified.

## P2 — Restructure & hygiene

### BL-008 — Restructure to group-by-type layout (option B)

- **Status:** done
- **Type:** refactor
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** `app/` (Admin + api), `core/` (db, common, TCPDF), `assets/`,
  `database/`, `docs/`, `tools/`.

### BL-009 — Stop committing vendor/ and TCPDF-main/

- **Status:** open
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** `assets/vendor` and `core/TCPDF-main` are still tracked (about
  3700 files, 63 MB). Move them to Composer dependencies and git ignore them.

### BL-010 — Security cleanup

- **Status:** done
- **Type:** fix
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** The debug script, the hardcoded default password and the hardcoded
  phone numbers are gone, `writeLog` is a no-op in production.

### BL-014 — Standardize the authentication (discussion)

- **Status:** open
- **Type:** refactor
- **Added:** 2026-12-14T16:20:00+08:00
- **Notes:** The app now uses server side sessions: the browser only holds a
  random token, the database stores its hash (see `core/common/session.php`).
  The next step is a decision on the long term standard:
  - keep the server side sessions, or move to JWT (in an HttpOnly cookie)?
  - OAuth2 / OIDC with a central identity provider (organisational SSO) or a
    local provider (e.g. Keycloak)?
  - How are refresh tokens, revocation and "log out everywhere" handled?
  - How do the roles and permissions travel - as claims or as database lookups?
  - Which CSRF strategy fits the cookie based approach?
  - Migration path for the existing accounts and the deployment on the VPS.

## P3 — Later

### BL-011 — Modernize frontend build

- **Status:** open
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Replace the deprecated Gulp/`gulp-sass` (node-sass is EOL).

### BL-012 — Upgrade dependencies

- **Status:** open
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Upgrade Ratchet/SendGrid/Sendinblue to current; PHP 8.x
  compatibility audit. The Brevo mailer uses the REST API directly, so the
  Sendinblue SDK is not needed any more.

### BL-013 — Rewrite README with dev setup

- **Status:** done
- **Type:** docs
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** The README documents the setup, the layout and the scripts.

## Features

### BL-015 — Announcements (dashboard + critical banner)

- **Status:** done
- **Type:** feat
- **Added:** 2026-12-14T16:20:00+08:00
- **Notes:** Two kinds of announcements: "general" ones on the dashboard and
  "critical" ones in the banner above the topbar. The banner is polled every
  minute. Only the super admin may manage them.

### BL-016 — Account recovery (forgot password)

- **Status:** done
- **Type:** feat
- **Added:** 2026-12-14T16:20:00+08:00
- **Notes:** A single use code is mailed through Brevo, stored as a hash and
  valid for 15 minutes. The answer never reveals whether an address is
  registered. The mail API key comes from `BREVO_API_KEY`.
  - **Manual steps for the deployment:** put the Brevo API key into `.env`,
    verify the sending domain (SPF/DKIM) in the Brevo account and set
    `MAIL_FROM_EMAIL` / `MAIL_FROM_NAME`. Without the key the recovery flow
    answers with the generic message and sends nothing.

## Open questions

### BL-017 — Authentication for the websocket server

- **Status:** open
- **Type:** fix
- **Added:** 2026-12-14T16:20:00+08:00
- **Notes:** `app/api/web_socket.php` (Ratchet) accepts any client that connects.
  It is not started by the app - the announcements use polling - but it needs
  an authentication handshake before it is ever enabled.

### BL-018 — Continuous integration

- **Status:** open
- **Type:** ci
- **Added:** 2026-12-17T20:30:00+08:00
- **Notes:** There is no CI and no test suite yet. A first workflow would
  lint every PHP file (`php -l`) and every JS file (`node --check`), then boot
  the database from `docker compose`, apply the schema and the seeds, create
  an admin and smoke test the pages. That combination would have caught the
  broken inserts and the missing columns that only showed up at runtime.
