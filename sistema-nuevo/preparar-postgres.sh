#!/usr/bin/env bash
# Deja PostgreSQL listo para el backoffice: servicio arriba, rol y base creados
# si hacía falta. Se puede correr de nuevo sin problema (no rompe nada si ya
# estaba todo listo). Usa las mismas variables de entorno que ConexionBd.php.
#
# Como root usa `su`; con otro usuario (lo normal en Ubuntu 24.04/26.04) usa `sudo`.
set -euo pipefail

# Corre un comando como root: directo si ya lo somos, con sudo si no.
_como_root() {
    if [ "$(id -u)" -eq 0 ]; then "$@"; else sudo "$@"; fi
}

# Corre un comando de shell como el usuario postgres.
_como_postgres() {
    if [ "$(id -u)" -eq 0 ]; then su postgres -c "$1"; else sudo -u postgres bash -c "$1"; fi
}

if ! pg_isready -q 2>/dev/null; then
    echo "Iniciando PostgreSQL..."
    _como_root service postgresql start
    for _ in $(seq 1 20); do
        pg_isready -q 2>/dev/null && break
        sleep 0.5
    done
fi

ROL="${BACKOFFICE_BD_USUARIO:-backoffice_app}"
CLAVE="${BACKOFFICE_BD_CLAVE:-backoffice_dev_2026}"
BASE="${BACKOFFICE_BD_NOMBRE:-backoffice}"

# Los valores se escriben dentro de una sentencia SQL: se aceptan solo caracteres que no la rompen.
[[ "$ROL" =~ ^[A-Za-z0-9_]+$ ]] || { echo "BACKOFFICE_BD_USUARIO solo admite letras, números y _" >&2; exit 1; }
[[ "$BASE" =~ ^[A-Za-z0-9_]+$ ]] || { echo "BACKOFFICE_BD_NOMBRE solo admite letras, números y _" >&2; exit 1; }
[[ "$CLAVE" =~ ^[A-Za-z0-9_.@%+=-]+$ ]] || { echo "BACKOFFICE_BD_CLAVE solo admite letras, números y _ . @ % + = -" >&2; exit 1; }

if [ "$(_como_postgres "psql -tAc \"SELECT 1 FROM pg_roles WHERE rolname='$ROL'\"")" != "1" ]; then
    echo "Creando rol de PostgreSQL '$ROL'..."
    _como_postgres "psql -c \"CREATE ROLE $ROL LOGIN PASSWORD '$CLAVE';\""
fi

if [ "$(_como_postgres "psql -tAc \"SELECT 1 FROM pg_database WHERE datname='$BASE'\"")" != "1" ]; then
    echo "Creando base de datos '$BASE'..."
    _como_postgres "createdb -O $ROL $BASE"
fi
