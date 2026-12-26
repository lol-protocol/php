#!/bin/bash
# Publica privacy-laws/ y copyright-laws/ (web, datos generados y API) en una carpeta del VPS.
# Sin argumentos solo simula; con --aplicar copia de verdad. Antes de copiar respalda lo que
# hubiera (~/respaldos/) y nunca borra: solo agrega o reemplaza archivos (sin rsync ni --delete).
# Uso: bash leyes-comunes/despliegue/desplegar-vps.sh [--aplicar]
# Config: .env en esta carpeta (ver .env.ejemplo), o LEYES_ENV=/otra/ruta.

set -euo pipefail

_AQUI="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
_RAIZ="$(cd "$_AQUI/../.." && pwd)"
_ENV=${LEYES_ENV:-$_AQUI/.env}

APLICAR=0
case "${1:-}" in
	"") ;;
	--aplicar) APLICAR=1 ;;
	*) sed -n "2,6p" "${BASH_SOURCE[0]}"; exit 2 ;;
esac

# shellcheck disable=SC1090
if [ -f "$_ENV" ]; then source "$_ENV"; fi
VPS_HOST=${VPS_HOST:-"<<COMPLETAR_VPS_HOST>>"}
VPS_USER=${VPS_USER:-"<<COMPLETAR_VPS_USER>>"}
VPS_PORT=${VPS_PORT:-22}
VPS_KEY=${VPS_KEY:-}
LEYES_DESTINO=${LEYES_DESTINO:-"<<COMPLETAR_LEYES_DESTINO>>"}
LEYES_MODULOS=${LEYES_MODULOS:-"privacy-laws copyright-laws"}

# Estos valores terminan en la línea de comandos de ssh: se validan con lista blanca.
# Al simular, un valor sin completar se muestra tal cual; al aplicar, detiene el script.
_validar() {	# _validar <nombre> <valor> <expresión>
	[[ "$2" =~ $3 ]] && return 0
	[ "$APLICAR" -eq 0 ] && [[ "$2" == "<<COMPLETAR_"* ]] && return 0
	printf 'ERROR: %s falta o no es válido: %q. Complétalo en %s\n' "$1" "${2:0:60}" "$_ENV" >&2
	exit 1
}
_validar VPS_HOST "$VPS_HOST" '^[A-Za-z0-9][A-Za-z0-9._:-]*$'
_validar VPS_USER "$VPS_USER" '^[a-z_][a-z0-9_-]*$'
_validar VPS_PORT "$VPS_PORT" '^[0-9]{1,5}$'
_validar LEYES_DESTINO "$LEYES_DESTINO" '^(/[A-Za-z0-9_-][A-Za-z0-9._-]*){2,}$'
_validar LEYES_MODULOS "$LEYES_MODULOS" '^(privacy-laws|copyright-laws)( (privacy-laws|copyright-laws))*$'

# Solo lo que usan la web y la API: lo que se copie queda PÚBLICO (ni pruebas, ni scripts, ni CSV de trabajo).
_RUTAS=()
for _modulo in $LEYES_MODULOS; do
	_datos=countries
	[ "$_modulo" = copyright-laws ] && _datos=jurisdictions
	_RUTAS+=("$_modulo/app" "$_modulo/api" "$_modulo/api.php" "$_modulo/$_datos/built")
done
cd "$_RAIZ"
for _ruta in "${_RUTAS[@]}"; do
	[ -e "$_ruta" ] || { echo "ERROR: falta $_RAIZ/$_ruta" >&2; exit 1; }
done

_FECHA=$(date +%Y%m%d-%H%M%S)
_PAQUETE="leyes-$_FECHA.tar.gz"
# Respaldo: solo de los módulos que ya estén; si falla, no se copia nada (set -e en el VPS).
_REMOTO="set -e; umask 022; mkdir -p ~/respaldos; sudo mkdir -p $LEYES_DESTINO; cd $LEYES_DESTINO
previos=''; for m in $LEYES_MODULOS; do if [ -d \$m ]; then previos=\"\$previos \$m\"; fi; done
if [ -n \"\$previos\" ]; then sudo tar -czf ~/respaldos/$_PAQUETE \$previos; echo \"Respaldo: ~/respaldos/$_PAQUETE\"
else echo 'Primera publicación: nada que respaldar'; fi
sudo tar -xzf ~/$_PAQUETE --no-same-owner -C $LEYES_DESTINO; rm ~/$_PAQUETE"

if [ "$APLICAR" -eq 0 ]; then
	echo "[simulacro] No se toca nada. Con --aplicar se haría, en $VPS_USER@$VPS_HOST:"
	echo "  1. Respaldar en ~/respaldos/ lo que ya haya de: $LEYES_MODULOS"
	echo "  2. Copiar a $LEYES_DESTINO $(find "${_RUTAS[@]}" -type f | wc -l) archivos de:"
	printf '       %s\n' "${_RUTAS[@]}"
	echo "  Nada se borra; los archivos que existan se reemplazan."
	exit 0
fi

_SSH=(ssh -p "$VPS_PORT" -o StrictHostKeyChecking=accept-new)
[ -n "$VPS_KEY" ] && _SSH+=(-i "${VPS_KEY/#\~/$HOME}")
echo "Subiendo $_PAQUETE ..."
tar --exclude=.gitkeep -czf - "${_RUTAS[@]}" | "${_SSH[@]}" "$VPS_USER@$VPS_HOST" "cat > ~/$_PAQUETE"
echo "Respaldando y copiando a $LEYES_DESTINO (puede pedir la contraseña de sudo) ..."
"${_SSH[@]}" -t "$VPS_USER@$VPS_HOST" "$_REMOTO"
echo "Listo: publicado en $LEYES_DESTINO"
