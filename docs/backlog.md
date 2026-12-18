# Backlog

The open work. Everything that is finished lives in `docs/backlog-archive.md`.

Status legend: `open` · `in progress` · `deferred` · `won't do`

Last reviewed: 2026-12-18

## Security

### BL-014 — Standardize the authentication (discussion)

- **Status:** open
- **Type:** refactor
- **Added:** 2026-12-14T16:20:00+08:00
- **Notes:** The app uses server side sessions: the browser only holds a
  random token, the database stores its hash (see `core/common/session.php`).
  The open decision is the long term standard:
  - keep the server side sessions, or move to JWT (in an HttpOnly cookie)?
  - OAuth2 / OIDC with a central identity provider (organisational SSO) or a
    local provider (e.g. Keycloak)?
  - How are refresh tokens, revocation and "log out everywhere" handled?
  - How do the roles and permissions travel - as claims or as database lookups?
  - Which CSRF strategy fits the cookie based approach?
  - Migration path for the existing accounts and the deployment on the VPS.

### BL-017 — Authentication for the websocket server

- **Status:** open
- **Type:** fix
- **Added:** 2026-12-14T16:20:00+08:00
- **Notes:** `app/api/web_socket.php` (Ratchet) accepts any client that connects.
  It is not started by the app - the announcements use polling - but it needs
  an authentication handshake before it is ever enabled.

## Deployment

### BL-019 — Production logging cleanup

- **Status:** open
- **Type:** chore
- **Added:** 2026-12-18T09:00:00+08:00
- **Notes:** The frontend no longer logs. What is left for the production
  deployment:
  - the `echo` calls that were used for debugging (about 360)
  - `JSON_PRETTY_PRINT` (about 50) - it only adds newlines and spacing
  - a pass over the leftover comments
  - `writeLog` stays, but it is already a no-op when `APP_ENV=production`

### BL-020 — Minify JS & PHP files

- **Status:** open
- **Type:** chore
- **Added:** 2026-12-18T09:00:00+08:00
- **Notes:** Depends on the build tooling (BL-011). The minified files that
  exist today (`assets/js/*.min.js`) are stale and one of them was removed
  because it still expected a password hash in the user list.

### BL-023 — Production follow-ups (manual steps)

- **Status:** open
- **Type:** chore
- **Added:** 2026-12-18T09:00:00+08:00
- **Notes:** The steps that cannot be done from the repository:
  - put the Brevo API key into `.env` (`BREVO_API_KEY`), verify the sending
    domain (SPF/DKIM) in the Brevo account and set `MAIL_FROM_EMAIL` /
    `MAIL_FROM_NAME`. Without the key the account recovery answers with the
    generic message and sends nothing.
  - reset the passwords of the accounts that were in the public database dumps
    (they were exposed until the history was purged).
  - GitHub may still serve the old objects by commit id until they are
    collected - ask the support team if the exposure has to end sooner.
  - set `APP_ENV=production` on the server and `APP_BASE_PATH` when the app
    runs behind a proxy or in a sub directory.

## Tech debt

### BL-009 — Stop committing vendor/ and TCPDF-main/

- **Status:** open
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** `assets/vendor` and `core/TCPDF-main` are still tracked (about
  3700 files, 63 MB). Move them to Composer dependencies and git ignore them.

### BL-011 — Modernize frontend build

- **Status:** open
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Replace the deprecated Gulp/`gulp-sass` (node-sass is EOL).

### BL-012 — Upgrade dependencies

- **Status:** open
- **Type:** chore
- **Added:** 2026-09-18T23:15:39+08:00
- **Notes:** Upgrade Ratchet/SendGrid to current; PHP 8.x compatibility audit.
  The Brevo mailer uses the REST API directly, so the Sendinblue SDK is not
  needed any more.

### BL-022 — Split the permissions table

- **Status:** open
- **Type:** refactor
- **Added:** 2026-12-18T09:00:00+08:00
- **Notes:** Split `permissions` into individual tables and set the id to be
  a foreign key on the user:
  - `permissions_criteria`
  - `permissions_users`
  - `permissions_reports`
  - `permissions_maps`
  - `permissions_assessment`
    - with the foreign key `user_barangay_permissions_id`, `ON DELETE CASCADE`

  This changes the data model: the roles point at a permission row today, so
  it needs a migration plan for the production database before it is started.

## Usability

### BL-021 — Show "no permission" instead of redirecting

- **Status:** open
- **Type:** ui
- **Added:** 2026-12-18T09:00:00+08:00
- **Notes:** Instead of redirecting to `no_permissions.php`, render the same
  content in place (e.g. on the users page when the user may not use it). The
  URL then stays on the page the user asked for.

## Continuous integration

### BL-018 — Continuous integration

- **Status:** open
- **Type:** ci
- **Added:** 2026-12-17T20:30:00+08:00
- **Notes:** There is no CI and no test suite yet. A first workflow would
  lint every PHP file (`php -l`) and every JS file (`node --check`), then boot
  the database from `docker compose`, apply the schema and the seeds, create
  an admin and smoke test the pages. That combination would have caught the
  broken inserts and the missing columns that only showed up at runtime.
