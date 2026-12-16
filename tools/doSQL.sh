#!/usr/bin/env bash
set -euo pipefail

DB_NAME="${DB_NAME:-Microlab}"
DB_USER="${DB_USER:-software}"
DB_PASS="${DB_PASS:-occipital}"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SQL_DIR="${SQL_DIR:-$SCRIPT_DIR/sql}"

usage ()
   {
    echo "Uso: $(basename "$0") <nombre>"
    echo "Ejemplo: $(basename "$0") 01   ->  $SQL_DIR/01.sql"
    exit 1
   }

main ()
   {
    if [ "$#" -lt 1 ]
       then
        usage
       fi

    local nombre="${1%.sql}"
    shift

    local file="$SQL_DIR/${nombre}.sql"

    if [ ! -f "$file" ]
       then
        echo "Error: no existe '$file'." >&2
        exit 1
       fi

    echo "==> Ejecutando $file en la base $DB_NAME como $DB_USER"

    PGPASSWORD="$DB_PASS" psql -U "$DB_USER" -d "$DB_NAME" -v ON_ERROR_STOP=1 "$@" < "$file"
   }

main "$@"