#!/usr/bin/env bash
#
# Restores a database dump into an installation.
#
# Usage:
#   tools/restore_db.sh --file ./backups/mabisa-20261218-120000.sql.gz [--env-file .env.prod] [--project mabisa-prod]
#
# The dump replaces the content of the database. A dump of the current state is
# taken before, so nothing is lost.

set -euo pipefail

cd "$(dirname "$0")/.."

ENV_FILE=".env"
PROJECT=""
FILE=""

while [ $# -gt 0 ]; do
  case "$1" in
    --env-file) ENV_FILE="$2"; shift 2 ;;
    --project) PROJECT="$2"; shift 2 ;;
    --file) FILE="$2"; shift 2 ;;
    *) echo "unknown option: $1" >&2; exit 2 ;;
  esac
done

if [ -z "$FILE" ]; then
  echo "the dump is missing: --file ./backups/mabisa-<timestamp>.sql.gz" >&2
  exit 2
fi
if [ ! -f "$FILE" ]; then
  echo "the dump $FILE does not exist" >&2
  exit 2
fi

COMPOSE=(docker compose --env-file "$ENV_FILE" -f compose.yaml)
if [ -n "$PROJECT" ]; then
  COMPOSE+=(-p "$PROJECT")
fi

echo "a dump of the current state is taken first"
"$0" --env-file "$ENV_FILE" ${PROJECT:+--project "$PROJECT"} --out ./backups

echo "restoring $FILE"
gzip -dc "$FILE" | "${COMPOSE[@]}" exec -T db mariadb \
  --user="${DB_USER:-mabisa}" \
  --password="${DB_PASS:-mabisa}" \
  "${DB_NAME:-mabisa2.0}"

echo "the database is restored"
