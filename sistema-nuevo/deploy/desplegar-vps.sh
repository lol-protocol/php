#!/usr/bin/env bash
# Actualiza sistema-nuevo en el VPS: respalda, trae el código y recompila el servicio de Java.
#
# Sin argumentos SOLO SIMULA: imprime lo que haría y no cambia nada. Con --aplicar lo ejecuta.
# Se corre EN EL VPS. No copia archivos ni usa rsync: el código llega con `git pull --ff-only`, así que nunca
# borra nada que no sea suyo. NO siembra la base (sembrar borra notas y filtros): eso es `./ejecutar.sh --regenerar`.
#
# Variables opcionales (con su valor por omisión):
#   REPO=/var/www/php                     el clon del repositorio
#   CARPETA=sistema-nuevo                 la carpeta del proyecto dentro del clon
#   RESPALDOS=/var/backups/sistema-nuevo  dónde van los respaldos (código y volcado de la base)
#   COMANDO_REINICIO=                     cómo reiniciar los servicios, p. ej. "sudo systemctl restart backoffice"
#                                         (FALTANTE: el repositorio no trae unidades de systemd; si queda vacío, solo avisa)
set -euo pipefail

REPO="${REPO:-/var/www/php}"
CARPETA="${CARPETA:-sistema-nuevo}"
RESPALDOS="${RESPALDOS:-/var/backups/sistema-nuevo}"
COMANDO_REINICIO="${COMANDO_REINICIO:-}"
APLICAR=0

_decir() { printf '%s\n' "$*"; }
_fallar() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }

# Ejecuta el comando (con --aplicar) o solo lo muestra (simulación).
_ejecutar() {
    if [ "$APLICAR" -eq 1 ]; then
        _decir "+ $*"
        "$@"
    else
        _decir "[simulación] $*"
    fi
}

# Vuelca la base a $1. Usa BACKOFFICE_BD_CLAVE (o ~/.pgpass) sin preguntar, y no deja un volcado a medias.
_volcar() {
    if ! (
        umask 077
        [ -z "${BACKOFFICE_BD_CLAVE:-}" ] || export PGPASSWORD="$BACKOFFICE_BD_CLAVE"
        pg_dump -w -h "${BACKOFFICE_BD_HOST:-localhost}" -p "${BACKOFFICE_BD_PUERTO:-5432}" \
            -U "${BACKOFFICE_BD_USUARIO:-backoffice_app}" "${BACKOFFICE_BD_NOMBRE:-backoffice}" | gzip > "$1.parcial"
    ); then
        rm -f "$1.parcial"
        _fallar "no se pudo volcar la base (¿BACKOFFICE_BD_CLAVE o ~/.pgpass?). No se actualizó nada."
    fi
    mv "$1.parcial" "$1"
}

# Respaldo previo del código y de la base (umask 077: el volcado trae datos y no debe leerlo cualquiera).
_respaldar() {
    local sello archivo volcado
    sello="$(date +%Y%m%d-%H%M%S)"
    archivo="$RESPALDOS/codigo-$sello.tar.gz"
    volcado="$RESPALDOS/base-$sello.sql.gz"
    _decir "Respaldo previo: $archivo y $volcado"
    _ejecutar mkdir -p "$RESPALDOS"
    if [ "$APLICAR" -eq 1 ]; then
        ( umask 077; tar -czf "$archivo" -C "$REPO" "$CARPETA" )
        _volcar "$volcado"
    else
        _decir "[simulación] tar -czf $archivo -C $REPO $CARPETA"
        _decir "[simulación] pg_dump ... | gzip > $volcado (con BACKOFFICE_BD_CLAVE o ~/.pgpass)"
    fi
}

_main() {
    [ "${1:-}" = "--aplicar" ] && APLICAR=1
    [ -e "$REPO/.git" ] || _fallar "$REPO no es un clon de git (REPO=...)."
    [ -d "$REPO/$CARPETA" ] || _fallar "no existe $REPO/$CARPETA (CARPETA=...)."
    command -v javac >/dev/null || _fallar "falta el JDK (apt install default-jdk-headless)."
    [ "$APLICAR" -eq 1 ] && _decir "== APLICANDO ==" || _decir "== SIMULACIÓN (usa --aplicar para ejecutar) =="

    _respaldar
    _ejecutar git -C "$REPO" pull --ff-only
    ( cd "$REPO/$CARPETA" && _ejecutar javac servicio-estadisticas-java/*.java )
    if [ -n "$COMANDO_REINICIO" ]; then
        _ejecutar bash -c "$COMANDO_REINICIO"
    else
        _decir "AVISO: COMANDO_REINICIO vacío; reinicia a mano los servicios (Java, PHP y panel)."
    fi
    _decir "Listo."
}

_main "$@"
