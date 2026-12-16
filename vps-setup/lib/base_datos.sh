# shellcheck shell=bash
# lib/base_datos.sh -- Base de datos PostgreSQL propia de cada app.
# Se carga desde lib.sh (source): no se ejecuta solo.

# setup_app_database <app> <archivo .env> <usuario dueno del .env>: crea (si PostgreSQL esta instalado)
# el rol y la base "app_<nombre>", les pone una contrasena aleatoria y la guarda como DATABASE_URL en
# el .env de la app (modo 600, solo del usuario de la app). Nada de la contrasena pasa por la linea de
# comandos ni por la pantalla: el SQL entra por stdin y el .env se escribe con umask 077.
#   - Idempotente: si el .env ya tiene DATABASE_URL, no se toca (no se rota la contrasena en cada corrida).
#   - Aislada: se revoca CONNECT a PUBLIC, asi el rol de otra app no puede entrar a esta base.
#   - APP_DB=0 la omite.
setup_app_database() {
    local app=$1 env_file=$2 owner=$3 db pw exists
    db="app_${app//-/_}"
    if [ "${APP_DB:-1}" = 0 ]; then
        echo "APP_DB=0: no se crea base de datos para $app."
        return 0
    fi
    if ! command -v psql > /dev/null 2>&1; then
        echo "AVISO: PostgreSQL no esta instalado (02_D-install-postgresql.sh): no se crea base de datos para $app."
        return 0
    fi
    if sudo test -f "$env_file" && sudo grep -q '^DATABASE_URL=' "$env_file"; then
        echo "  La base de datos de $app ya esta configurada (.env con DATABASE_URL): se conserva."
        return 0
    fi
    pw=$(openssl rand -hex 16)
    # "cd /": el usuario postgres no puede entrar a la carpeta actual (psql avisaria de ello)
    exists=$(cd / && sudo -u postgres psql -tAc "SELECT 1 FROM pg_roles WHERE rolname='$db'")
    if [ "$exists" = 1 ]; then
        printf "ALTER ROLE %s WITH LOGIN PASSWORD '%s';\n" "$db" "$pw" | (cd / && sudo -u postgres psql -q -v ON_ERROR_STOP=1)
    else
        printf "CREATE ROLE %s LOGIN PASSWORD '%s';\n" "$db" "$pw" | (cd / && sudo -u postgres psql -q -v ON_ERROR_STOP=1)
    fi
    exists=$(cd / && sudo -u postgres psql -tAc "SELECT 1 FROM pg_database WHERE datname='$db'")
    [ "$exists" = 1 ] || (cd / && sudo -u postgres createdb --owner="$db" "$db")
    printf 'REVOKE ALL ON DATABASE %s FROM PUBLIC;\n' "$db" | (cd / && sudo -u postgres psql -q -v ON_ERROR_STOP=1)
    printf 'DATABASE_URL=postgresql://%s:%s@localhost:5432/%s\n' "$db" "$pw" "$db" \
        | sudo sh -c 'umask 077; [ -z "$(tail -c1 "$1" 2> /dev/null)" ] || echo >> "$1"; cat >> "$1"' sh "$env_file"   # AGREGA: no pisa otras variables del .env
    sudo chown "$owner:$owner" "$env_file"
    sudo chmod 600 "$env_file"
    echo "  Base de datos '$db' creada; la conexion (DATABASE_URL) esta en $env_file (solo la lee $owner)."
}
