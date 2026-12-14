# Backlog

## P0 — Security / data disposal

### BL-001 — Quarantine sensitive data

- **Status:** deferred
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Priority P0. Move all sensitive content into a single top-level `sensitive/` folder and update `.gitignore`.
  - `db/*.sql` (46 dumps with real emails, phone numbers, hashed passwords)
  - `documentation/super_admin.sql`, `documentation/queries.sql`, `documentation/tables.sql`
  - `manual.zip` (app screenshots)
  - DB credentials in `db/db.php`
  - User takes further action on the quarantined data.

### BL-002 — Purge sensitive data from git history

- **Status:** deferred
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Priority P0. Moving files does not remove them from history. Use `git filter-repo` to rewrite history, then force-push. Approved by user; collaborators must re-clone.

### BL-003 — Verify nested TODO repo does not conflict

- **Status:** deferred
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Priority P0. `TODO/` is kept as its own repo (`spectrMeltdown/mabisa2.0-todos.git`). Confirm main `.gitignore` (`.cursor/`, `TODO/`) does not interfere.

## P1 — Get the project running

### BL-004 — Pin toolchain with mise

- **Status:** deferred
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Priority P1. Add `.mise.toml` pinning PHP 8.2, Composer, and Node 22. Code requires PHP 8.0+ (`str_contains`, union return types).

### BL-005 — Canonical database schema + Docker MySQL

- **Status:** deferred
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Priority P1. Pick the canonical schema from the 46 dumps, create one clean `database/schema.sql` + seed. Stand up pinned MySQL via Docker.

### BL-006 — Move DB credentials to env/config

- **Status:** deferred
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Priority P1. Remove hardcoded root/empty creds from `db/db.php`; load from `.env`/config.

### BL-007 — Install deps and verify app runs

- **Status:** deferred
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Priority P1. `composer install` + `npm install`; verify login flow works end-to-end.

## P2 — Restructure & hygiene

### BL-008 — Restructure to group-by-type layout (option B)

- **Status:** deferred
- **Type:** refactor
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Priority P2. Layout B chosen: `app/` (Admin + api), `core/` (db, common, TCPDF), `assets/` (css/js/scss/img/vendor), `config/`, `database/`, `docs/`, `tools/` (gulp/browsersync). Fix `$pathPrepend`/`require` paths as needed.

### BL-009 — Stop committing vendor/ and TCPDF-main/

- **Status:** deferred
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Priority P2. Remove from git, add to `.gitignore`, manage via Composer.

### BL-010 — Security cleanup

- **Status:** deferred
- **Type:** fix
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Priority P2. Remove `Admin/test.php`, `Admin/script.php`, hardcoded default password `value="iloveyou"` in `Admin/users_update.php`, add production guard on `writeLog`.

## P3 — Later

### BL-011 — Modernize frontend build

- **Status:** deferred
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Priority P3. Replace deprecated Gulp/`gulp-sass` (node-sass is EOL).

### BL-012 — Upgrade dependencies

- **Status:** deferred
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Priority P3. Upgrade Ratchet/SendGrid/Sendinblue to current; PHP 8.x compatibility audit.

### BL-013 — Rewrite README with dev setup

- **Status:** deferred
- **Type:** docs
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Priority P3. Document setup, structure, and run instructions.
