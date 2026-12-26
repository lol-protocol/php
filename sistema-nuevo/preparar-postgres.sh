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

HOST="${BACKOFFICE_BD_HOST:-localhost}"
PUERTO="${BACKOFFICE_BD_PUERTO:-5432}"
ROL="${BACKOFFICE_BD_USUARIO:-backoffice_app}"
CLAVE="${BACKOFFICE_BD_CLAVE:-backoffice_dev_2026}"
BASE="${BACKOFFICE_BD_NOMBRE:-backoffice}"

# Los valores se escriben dentro de comandos y sentencias SQL: se aceptan solo caracteres que no los rompen.
[[ "$HOST" =~ ^[A-Za-z0-9_.:-]+$ ]] || { echo "BACKOFFICE_BD_HOST solo admite letras, números y _ . : -" >&2; exit 1; }
[[ "$PUERTO" =~ ^[0-9]+$ ]] || { echo "BACKOFFICE_BD_PUERTO solo admite números" >&2; exit 1; }
[[ "$ROL" =~ ^[A-Za-z0-9_]+$ ]] || { echo "BACKOFFICE_BD_USUARIO solo admite letras, números y _" >&2; exit 1; }
[[ "$BASE" =~ ^[A-Za-z0-9_]+$ ]] || { echo "BACKOFFICE_BD_NOMBRE solo admite letras, números y _" >&2; exit 1; }
[[ "$CLAVE" =~ ^[A-Za-z0-9_.@%+=-]+$ ]] || { echo "BACKOFFICE_BD_CLAVE solo admite letras, números y _ . @ % + = -" >&2; exit 1; }

# Con la base en otra máquina no se crea nada acá: solo se comprueba que se puede entrar.
if [[ "$HOST" =~ ^(localhost|127\.0\.0\.1|::1)$ ]]; then
    if ! pg_isready -q -p "$PUERTO" 2>/dev/null; then
        echo "Iniciando PostgreSQL..."
        _como_root service postgresql start
        for _ in $(seq 1 20); do
            pg_isready -q -p "$PUERTO" 2>/dev/null && break
            sleep 0.5
        done
    fi

    if [ "$(_como_postgres "psql -p $PUERTO -tAc \"SELECT 1 FROM pg_roles WHERE rolname='$ROL'\"")" != "1" ]; then
        echo "Creando rol de PostgreSQL '$ROL'..."
        _como_postgres "psql -p $PUERTO -c \"CREATE ROLE $ROL LOGIN PASSWORD '$CLAVE';\""
    fi

    if [ "$(_como_postgres "psql -p $PUERTO -tAc \"SELECT 1 FROM pg_database WHERE datname='$BASE'\"")" != "1" ]; then
        echo "Creando base de datos '$BASE'..."
        _como_postgres "createdb -p $PUERTO -O $ROL $BASE"
    fi
fi

if ! PGPASSWORD="$CLAVE" psql -w -h "$HOST" -p "$PUERTO" -U "$ROL" -d "$BASE" -tAc 'SELECT 1' >/dev/null; then
    echo "No se puede entrar a la base '$BASE' con el usuario '$ROL' en $HOST:$PUERTO." >&2
    echo "Si cambiaste BACKOFFICE_BD_CLAVE después de crear el usuario, actualízala en PostgreSQL:" >&2
    echo "  sudo -u postgres psql -p $PUERTO -c \"ALTER ROLE $ROL PASSWORD 'TU_CLAVE';\"" >&2
    exit 1
fi
