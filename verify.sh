#!/usr/bin/env bash
set -euo pipefail

FILE=$(ls -t "$HOME"/backup/db_cuaca/db_cuaca_*.dump | { head -n 1; cat > /dev/null; })
sha256sum -c "$FILE.sha256"

docker exec -i -e PGPASSFILE=/root/.pgpass postgres \
  dropdb -h localhost -U postgres --if-exists db_cuaca_verify

docker exec -i -e PGPASSFILE=/root/.pgpass postgres \
  createdb -h localhost -U postgres db_cuaca_verify

docker exec -i -e PGPASSFILE=/root/.pgpass postgres \
  pg_restore -h localhost -U postgres -d db_cuaca_verify --no-owner < "$FILE"

q() {
  docker exec -i -e PGPASSFILE=/root/.pgpass postgres \
    psql -h localhost -U postgres -Atd "$1" -c "SELECT count(*) FROM public.$2;"
}

for t in cuaca lokasi migrations; do
  echo "$t: prod=$(q db_cuaca $t) backup=$(q db_cuaca_verify $t)"
done