#!/bin/bash
# Sube vps-setup/ y landing-page/ al VPS SIN ejecutar nada en el. Sin argumentos solo simula;
# con --aplicar sube de verdad. Antes de copiar respalda lo que ya hubiera en el VPS
# (~/respaldos/) y nunca borra: solo agrega o reemplaza archivos (no usa rsync ni --delete).
# Uso: ./despliegue/desplegar-vps.sh [--aplicar]
# Config: vps.env junto a los scripts de vps-setup (ver config/vps.env.example) o VPS_ENV=/otra/ruta.
# Despues, en el VPS: cd ~/REMOTE_DIR/vps-setup && ./00-preflight.sh

set -eo pipefail

_AQUI="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
_RAIZ="$(cd "$_AQUI/../.." && pwd)"   # la carpeta que contiene vps-setup/ y landing-page/
_ENV=${VPS_ENV:-$_AQUI/../vps.env}
# shellcheck disable=SC1090
[ -f "$_ENV" ] && source "$_ENV"

VPS_USER=${VPS_USER:-ubuntu}
VPS_PORT=${VPS_PORT:-22}
REMOTE_DIR=${REMOTE_DIR:-vps-setup-run}

# Estos valores terminan en la linea de comandos de ssh: se validan con lista blanca.
_invalido() { echo "ERROR: $1 invalido: $(printf "%q" "${2:0:60}")" >&2; exit 2; }
[[ "${VPS_HOST:-}" =~ ^[A-Za-z0-9][A-Za-z0-9._:-]*$ ]] || { echo "ERROR: falta VPS_HOST (o es invalido) en $_ENV" >&2; exit 1; }
[[ "$VPS_USER" =~ ^[a-z_][a-z0-9_-]*$ ]] || _invalido VPS_USER "$VPS_USER"
[[ "$VPS_PORT" =~ ^[0-9]{1,5}$ ]] || _invalido VPS_PORT "$VPS_PORT"
[[ "$REMOTE_DIR" =~ ^[A-Za-z0-9][A-Za-z0-9._-]*$ ]] || _invalido REMOTE_DIR "$REMOTE_DIR"

APLICAR=0
case "${1:-}" in
	"") ;;
	--aplicar) APLICAR=1 ;;
	*) sed -n "2,5p" "$0"; exit 2 ;;
esac

_SSH=(ssh -p "$VPS_PORT" -o StrictHostKeyChecking=accept-new)
[ -n "${VPS_KEY:-}" ] && _SSH+=(-i "${VPS_KEY/#\~/$HOME}")
_DESTINO="$VPS_USER@$VPS_HOST"

# Respaldo remoto: solo si ya hay algo; el nombre lleva la fecha, asi que no pisa otro respaldo.
_RESPALDO="mkdir -p ~/respaldos && cd ~ && if [ -d $REMOTE_DIR ]; then tar -czf ~/respaldos/$REMOTE_DIR-\$(date +%Y%m%d-%H%M%S).tar.gz $REMOTE_DIR && echo \"Respaldo hecho en ~/respaldos\"; else echo \"Primera subida: nada que respaldar\"; fi"
_SUBIDA="mkdir -p ~/$REMOTE_DIR && tar -xzf - -C ~/$REMOTE_DIR"

if [ "$APLICAR" -eq 0 ]; then
	echo "[simulacro] no se toca nada. Con --aplicar se haria:"
	echo "  1. en $_DESTINO: $_RESPALDO"
	echo "  2. tar -C $_RAIZ -czf - vps-setup landing-page (sin vps.env ni tests) | ssh ... \"$_SUBIDA\""
	echo "  Nada se borra en el VPS; los archivos que existan se reemplazan."
	exit 0
fi

echo "Respaldando lo que haya en $_DESTINO:~/$REMOTE_DIR ..."
"${_SSH[@]}" "$_DESTINO" "$_RESPALDO"
echo "Subiendo vps-setup y landing-page ..."
tar -C "$_RAIZ" --exclude="vps-setup/vps.env" --exclude="vps-setup/tests" -czf - vps-setup landing-page \
	| "${_SSH[@]}" "$_DESTINO" "$_SUBIDA"
echo "Listo. En el VPS: cd ~/$REMOTE_DIR/vps-setup && chmod +x ./*.sh && ./00-preflight.sh"
