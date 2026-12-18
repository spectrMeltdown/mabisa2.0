#!/usr/bin/env bash
#
# Backs up the database of an installation.
#
# Usage:
#   tools/backup_db.sh [--env-file .env.prod] [--project mabisa-prod] [--out ./backups]
#
# The dump is written to <out>/mabisa-<timestamp>.sql.gz. The old dumps are
# kept (see KEEP in the script).

set -euo pipefail

cd "$(dirname "$0")/.."

ENV_FILE=".env"
PROJECT=""
OUT="./backups"
KEEP=14

while [ $# -gt 0 ]; do
  case "$1" in
    --env-file) ENV_FILE="$2"; shift 2 ;;
    --project) PROJECT="$2"; shift 2 ;;
    --out) OUT="$2"; shift 2 ;;
    --keep) KEEP="$2"; shift 2 ;;
    *) echo "unknown option: $1" >&2; exit 2 ;;
  esac
done

COMPOSE=(docker compose --env-file "$ENV_FILE" -f compose.yaml)
if [ -n "$PROJECT" ]; then
  COMPOSE+=(-p "$PROJECT")
fi

mkdir -p "$OUT"
STAMP="$(date +%Y%m%d-%H%M%S)"
FILE="$OUT/mabisa-$STAMP.sql.gz"

echo "backing up the database to $FILE"
"${COMPOSE[@]}" exec -T db mariadb-dump \
  --user="${DB_USER:-mabisa}" \
  --password="${DB_PASS:-mabisa}" \
  --single-transaction \
  --routines \
  --events \
  --triggers \
  "${DB_NAME:-mabisa2.0}" | gzip -9 > "$FILE"

# the dump is only useful when it can be read back
gzip -t "$FILE"
echo "the dump is $FILE ($(du -h "$FILE" | cut -f1))"

# keep the last dumps, drop the older ones
ls -1t "$OUT"/mabisa-*.sql.gz 2>/dev/null | tail -n "+$((KEEP + 1))" | while read -r old; do
  echo "removing the old dump $old"
  rm -f "$old"
done
