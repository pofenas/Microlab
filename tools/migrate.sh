#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SQL_DIR="$SCRIPT_DIR/sql"
FOXPRO_SQL="$SCRIPT_DIR/../writable/foxpro.sql"

START="${1:-}"
START="${START%.sql}"

if [ -n "$START" ] && [ ! -f "$SQL_DIR/$START.sql" ]
   then
    echo "Error: no existe '$SQL_DIR/$START.sql'." >&2
    exit 1
   fi

BASE_DONE=0

if [ -z "$START" ] || [ "$START" = "01" ]
   then
    echo "==> Esquema base (01.sql)"
    if ! "$SCRIPT_DIR/doSQL.sh" 01
       then
        echo "Error en 01.sql. Abortando." >&2
        exit 1
       fi

       echo "==> Carga de datos FoxPro (foxpro.sql)"
    if [ ! -f "$FOXPRO_SQL" ]
       then
        echo "Error: no existe '$FOXPRO_SQL'." >&2
        exit 1
       fi
       if ! sed -E \
            -e '/^CREATE SCHEMA public/d' \
            -e '/^ALTER SCHEMA public/d' \
            -e 's/^SET search_path = public/SET search_path = foxpro/' \
            -e 's/\bpublic\./foxpro./g' \
            -e '/OWNER TO/d' \
            -e '/^GRANT /d' \
            -e '/^REVOKE /d' \
            -e '/^SET SESSION AUTHORIZATION/d' \
            "$FOXPRO_SQL" | psql -U software -d Microlab -v ON_ERROR_STOP=1
       then
        echo "Error en foxpro.sql. Abortando." >&2
        exit 1
       fi
    echo "==> Migraciones y seeder (post-clone.sh)"
    if ! "$SCRIPT_DIR/post-clone.sh"
       then
        echo "Error en post-clone.sh. Abortando." >&2
        exit 1
       fi

    BASE_DONE=1
   fi

echo "==> Scripts de traspaso"
started=$BASE_DONE

while IFS= read -r file
   do
    base="$(basename "$file" .sql)"

    if [ "$base" = "01" ]
       then
        continue
       fi

    if [ "$started" -eq 0 ]
       then
        if [ "$base" != "$START" ]
           then
            continue
           fi
        started=1
       fi

    echo "-- Ejecutando $base.sql"
    if ! "$SCRIPT_DIR/doSQL.sh" "$base"
       then
        echo "Error en $base.sql. Abortando." >&2
        exit 1
       fi
   done < <(find "$SQL_DIR" -maxdepth 1 -type f -name '*.sql' -printf '%f\n' | sort -V)

if [ "$started" -eq 0 ]
   then
    echo "Error: no se encontró el script de inicio '$START'." >&2
    exit 1
   fi

echo "==> Proceso completado."