# Backlog archive

Closed items, newest first. The open work lives in `docs/backlog.md`.

Each entry keeps its id (ids are never reused), the type, the date it was
closed, the commit that closed it and the outcome in one or two lines. The
longer story stays in the git history.

---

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
