#!/usr/bin/env bash
set -euo pipefail

WEB_GROUP="${WEB_GROUP:-www-data}"
SEED_CLASS="${SEED_CLASS:-InitialSeeder}"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"

log ()
   {
    echo -e "\n==> $*"
   }

die ()
   {
    echo "Error: $*" >&2
    exit 1
   }

require_cmd ()
   {
    command -v "$1" >/dev/null 2>&1 || die "Falta el comando '$1'."
   }

ask_yes_no ()
   {
    local prompt="$1"
    local reply
    read -r -p "$prompt [s/N]: " reply
    [[ "$reply" =~ ^[sSyY]$ ]]
   }

setup_composer ()
   {
    log "Instalando dependencias con Composer..."
    composer install --no-interaction
   }

setup_writable ()
   {
    local writable="$PROJECT_ROOT/writable"
    log "Preparando writable/ y permisos..."

    if [ ! -d "$writable" ]
    then
        die "No existe $writable. ¿Estás en la raíz correcta del proyecto?"
    fi

    local sub
    for sub in cache logs session uploads debugbar
    do
        mkdir -p "$writable/$sub"
    done

    if getent group "$WEB_GROUP" >/dev/null 2>&1
    then
        if chgrp -R "$WEB_GROUP" "$writable" 2>/dev/null
        then
            log "Grupo '$WEB_GROUP' aplicado a writable/."
        else
            echo "No se pudo cambiar el grupo sin privilegios; reintentando con sudo..."
            if ! sudo chgrp -R "$WEB_GROUP" "$writable"
            then
                echo "Aviso: no se pudo aplicar el grupo '$WEB_GROUP' a writable/."
            fi
        fi

        chmod -R 775 "$writable" 2>/dev/null || true
        find "$writable" -type d -exec chmod g+s {} + 2>/dev/null || true

        if ! id -nG "$USER" | grep -qw "$WEB_GROUP"
        then
            echo "Aviso: tu usuario no está en el grupo '$WEB_GROUP'."
            echo "Para futuras ejecuciones: sudo usermod -aG $WEB_GROUP $USER y vuelve a iniciar sesión."
        fi
    else
        echo "Aviso: el grupo '$WEB_GROUP' no existe. Se aplican permisos sin grupo."
        chmod -R 775 "$writable" 2>/dev/null || true
    fi
   }
setup_env ()
   {
    log "Comprobando .env..."
    if [ ! -f "$PROJECT_ROOT/.env" ]
    then
        cp "$PROJECT_ROOT/env" "$PROJECT_ROOT/.env"
        echo "Creado .env desde la plantilla."
        echo "IMPORTANTE: edita las credenciales de la base de datos (demo) antes de migrar."
    else
        echo ".env ya existe; no se toca."
    fi
   }

run_database ()
   {
    log "Aplicando migraciones..."
    if ! php "$PROJECT_ROOT/spark" migrate
       then
        die "Falló la migración. Revisa la conexión y las migraciones."
       fi

    log "Sembrando datos mínimos..."
    if ! php "$PROJECT_ROOT/spark" db:seed "$SEED_CLASS"
       then
        die "Falló el seeder '$SEED_CLASS'. Revisa el orden de inserción y las FK."
       fi

    log "Estado de migraciones:"
    php "$PROJECT_ROOT/spark" migrate:status
   }

setup_repo ()
   {
    log "Configurando repositorio Git..."

    if git -C "$PROJECT_ROOT" remote get-url origin >/dev/null 2>&1
    then
        if ! git -C "$PROJECT_ROOT" remote get-url upstream >/dev/null 2>&1
        then
            git -C "$PROJECT_ROOT" remote rename origin upstream
            echo "Remoto 'origin' renombrado a 'upstream' (repo base)."
        fi
    fi

    local repo_name
    read -r -p "Nombre del nuevo repo (usuario/nombre), vacío para omitir: " repo_name
    if [ -z "$repo_name" ]
    then
        echo "Creación de repo omitida."
        return
    fi

    local visibility="--private"
    if ask_yes_no "¿Repositorio público?"
    then
        visibility="--public"
    fi

    gh repo create "$repo_name" "$visibility" --source="$PROJECT_ROOT" --remote=origin --push
   }

main ()
   {
    cd "$PROJECT_ROOT"

    require_cmd php
    require_cmd composer

    setup_composer
    setup_writable
    setup_env

    if ask_yes_no "¿Ejecutar migraciones y seed en la base demo?"
    then
        run_database
    fi

    if ask_yes_no "¿Crear el repositorio nuevo en GitHub?"
    then
        require_cmd gh
        setup_repo
    fi

    log "Proceso completado. Revisa .env y prueba la web."
   }

main "$@"