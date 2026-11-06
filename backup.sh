#!/usr/bin/env bash
set -euo pipefail

DIR="$HOME/backup/db_cuaca"
mkdir -p "$DIR"
TS=$(date +%Y%m%d_%H%M)
FILE="$DIR/db_cuaca_$TS.dump"

docker exec -i -e PGPASSFILE=/root/.pgpass postgres \
  pg_dump -h localhost -U r_backup -Fc db_cuaca > "$FILE"

sha256sum "$FILE" > "$FILE.sha256"
docker exec -i postgres pg_restore -l < "$FILE" > /dev/null
find "$DIR" -name 'db_cuaca_*' -mtime +7 -delete
echo "$(date '+%F %T') OK $FILE"