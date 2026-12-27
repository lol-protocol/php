#!/usr/bin/env bash
# Copia interruptores/ a un VPS Ubuntu.
# Sin argumentos solo SIMULA; con --aplicar copia de verdad.
# Respalda antes de copiar. Nunca borra nada del VPS (no usa rsync ni --delete) ni copia tu var/ local.
# Se corre desde Git Bash o WSL en Windows (necesita bash, tar y ssh).
set -euo pipefail

_aqui="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
_raiz="$(cd "$_aqui/../.." && pwd)"
_aplicar=0

_error() { echo "ERROR: $*" >&2; exit 1; }

case "${1:-}" in
	"") ;;
	--aplicar) _aplicar=1 ;;
	*) _error "uso: desplegar-vps.sh [--aplicar]" ;;
esac

[ -f "$_aqui/.env" ] || _error "falta despliegue/.env (copia .env.ejemplo y completa los valores)"
# Se quitan los \r por si el .env se editó en Windows: sin esto cada valor quedaría con un \r pegado.
# shellcheck disable=SC1090
. <(tr -d '\r' < "$_aqui/.env")
for _v in VPS_USUARIO VPS_HOST VPS_PUERTO VPS_RUTA; do
	_valor="${!_v:-}"
	case "$_valor" in ""|*"<<COMPLETAR"*) _error "completa $_v en despliegue/.env" ;; esac
done
case "$VPS_RUTA" in /*) ;; *) _error "VPS_RUTA debe ser una ruta absoluta del VPS (empieza por /), sin ~" ;; esac
case "$VPS_RUTA" in *"'"*) _error "VPS_RUTA no puede llevar comillas simples" ;; esac
case "$VPS_PUERTO" in *[!0-9]*) _error "VPS_PUERTO debe ser un número (normalmente 22)" ;; esac

# Todo viaja en un solo tar: lo que ya existe en el VPS se sobrescribe, no se borra. El estado (var/) no viaja.
_empaquetar() {
	tar -C "$_raiz" --exclude=interruptores/var --exclude=interruptores/despliegue/.env -czf - interruptores
}
_ssh() { ssh -p "$VPS_PUERTO" "$VPS_USUARIO@$VPS_HOST" "$@"; }

_archivos="$(_empaquetar | tar -tzf - | grep -vc '/$' || true)"
echo "Destino: $VPS_USUARIO@$VPS_HOST:$VPS_RUTA (puerto $VPS_PUERTO)"
echo "Carpeta: interruptores · $_archivos archivos"
if [ "$_aplicar" -eq 0 ]; then
	echo "SIMULACION: no se copió nada. Para copiar de verdad: $0 --aplicar"
	exit 0
fi

# El respaldo incluye var/ (usuarios y claves cifradas): solo su dueño lo lee.
_marca="$(date +%Y%m%d-%H%M%S)"
echo "Respaldando lo que ya hay en el VPS (si hay algo) en $VPS_RUTA/respaldos/interruptores-$_marca.tar.gz"
_ssh "mkdir -p '$VPS_RUTA/respaldos' && cd '$VPS_RUTA' && { [ ! -d interruptores ] || (umask 077 && tar -czf 'respaldos/interruptores-$_marca.tar.gz' interruptores); }"
echo "Copiando..."
_empaquetar | _ssh "mkdir -p '$VPS_RUTA' && tar -xzf - -C '$VPS_RUTA'"
echo "Comprobando en el VPS (php bin/generar.php --comprobar)..."
_ssh "cd '$VPS_RUTA/interruptores' && php bin/generar.php --comprobar" || _error "la comprobación falló en el VPS (¿faltan php-cli o php-mbstring?)"
echo "Listo. El cron de los cambios programados y el servidor web del panel no los configura este script."
