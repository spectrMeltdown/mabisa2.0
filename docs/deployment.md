# Deployment

How the app goes onto a server. Every stage runs containerized: the app is an
Apache/PHP image, the database is MariaDB. The stages live next to each other
on one host, each in its own compose project with its own database and
volumes.

## What is needed on the server

- Docker with the Compose plugin
- a reverse proxy in front of the app (Caddy, nginx or Apache of the host) that
  terminates the TLS and forwards to `127.0.0.1:8080`
- a place for the environment files and the backups, outside of the web root

## The environment file

Every stage has its own file with the secrets. It is never in the repository:

```sh
cp .env.example .env.prod
chmod 600 .env.prod
```

Fill in at least:

| Variable           | Meaning                                              |
| ------------------ | ---------------------------------------------------- |
| `DB_NAME`          | the name of the database of the stage                 |
| `DB_USER`          | the user of the app                                  |
| `DB_PASS`          | the password of the user of the app                  |
| `DB_ROOT_PASSWORD` | the password of the root account (the backups need it) |
| `BREVO_API_KEY`    | the API key for the account recovery emails          |

`APP_ENV` is `production`, `LOG_LEVEL` is `warning` and `LOG_FILE` points
into the log volume. `APP_BASE_PATH` is only needed when the app is not at
the root of the domain.

## The first start

```sh
# the app and the database
docker compose --env-file .env.prod -f compose.yaml -f compose.prod.yaml up -d

# the schema of the database
docker compose --env-file .env.prod -f compose.yaml -f compose.prod.yaml \
  exec -T db mariadb -uroot -p"$DB_ROOT_PASSWORD" "$DB_NAME" < database/schema.sql

# the migrations that are missing (none after a fresh schema)
docker compose --env-file .env.prod -f compose.yaml -f compose.prod.yaml \
  exec web php tools/migrate.php --status
docker compose --env-file .env.prod -f compose.yaml -f compose.prod.yaml \
  exec web php tools/migrate.php

# the first account
docker compose --env-file .env.prod -f compose.yaml -f compose.prod.yaml \
  exec web php tools/create_admin.php
```

The reference data (the roles, the permissions and the barangays) comes from
`database/seed.sql`. The sample criteria in `database/seed_criteria.sql` are
for the development environment only - a stage that should not carry sample
data does not load them.

## Behind the reverse proxy

The app is published on `127.0.0.1:8080` and nothing else. A Caddy
configuration looks like this:

```
mabisa.example.gov.ph {
    reverse_proxy 127.0.0.1:8080
}
```

With nginx the same thing is a `proxy_pass http://127.0.0.1:8080;` in a
server block. The certificate is handled by the proxy.

## What lives in the volumes

| Volume         | What is in it                                          |
| -------------- | ------------------------------------------------------ |
| `db-data`      | the database                                           |
| `uploads`      | the uploaded files (the profile pictures)               |
| `logs`         | the log file of the app (`LOG_FILE`)                   |

A deployment that replaces the containers keeps them: only the image is
rebuilt.

```sh
docker compose --env-file .env.prod -f compose.yaml -f compose.prod.yaml \
  pull && docker compose --env-file .env.prod -f compose.yaml -f compose.prod.yaml up -d
```

## Backups

`tools/backup_db.sh` writes a compressed dump of the database and keeps the
last fourteen of them:

```sh
tools/backup_db.sh --env-file .env.prod --project mabisa-prod --out /var/backups/mabisa
```

`tools/restore_db.sh` puts one back. It takes a dump of the current state
first, so a restore does not lose anything:

```sh
tools/restore_db.sh --file /var/backups/mabisa/mabisa-20261218-120000.sql.gz \
  --env-file .env.prod --project mabisa-prod
```

The dumps contain the data of the users, so they belong next to the
environment files and not in the repository. A cron job calls the backup
script once a day.

## The log

With `LOG_FILE=/var/log/mabisa/app.log` the entries land in the log volume of
the stage. They can be read with:

```sh
docker compose --env-file .env.prod -f compose.yaml -f compose.prod.yaml \
  exec web tail -f /var/log/mabisa/app.log
```

Without `LOG_FILE` the entries go to the output of the container
(`docker compose logs web`).

The levels are `debug`, `info`, `warning` and `error`. `LOG_LEVEL=warning` is
the default of production; `LOG_LEVEL=debug` turns everything on, also in
production, when a problem has to be looked at.

## The steps that stay manual

- the Brevo account: the API key, the verification of the sending domain
  (SPF/DKIM) and the sender (`MAIL_FROM_EMAIL`)
- the passwords of the accounts that were in the public database dumps
- the certificates of the reverse proxy

## Checking a deployment

```sh
# the app answers
curl -sI http://127.0.0.1:8080/app/Admin/login.php | head -1

# the database is healthy
docker compose --env-file .env.prod -f compose.yaml -f compose.prod.yaml ps

# the smoke test against the deployment
SMOKE_URL=https://mabisa.example.gov.ph SMOKE_ADMIN_PASSWORD=... \
  php tools/smoke_test.php
```
