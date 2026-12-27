#!/usr/bin/env bash
# Copia la galería de siluetas-ancestrales (páginas estáticas) a un VPS Ubuntu.
# Sin argumentos solo SIMULA; con --aplicar copia de verdad.
# Respalda antes de copiar. Nunca borra nada del VPS (no usa rsync ni --delete).
# Se corre desde Git Bash o WSL en Windows (necesita bash, tar y ssh).
set -euo pipefail

_aqui="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
_raiz="$(cd "$_aqui/.." && pwd)"
# Lo único que necesitan las páginas: ellas mismas y los scripts que cargan. El cd hace que el comodín se expanda aquí.
cd "$_raiz"
_publicar=(galeria.html prendas.html dist/siluetas-ancestrales.js galeria/*.js)
_aplicar=0

_error() { echo "ERROR: $*" >&2; exit 1; }

case "${1:-}" in
	"") ;;
	--aplicar) _aplicar=1 ;;
	*) _error "uso: desplegar-vps.sh [--aplicar]" ;;
esac

[ -f "$_aqui/.env" ] || _error "falta despliegue/.env (copia .env.ejemplo y completa los valores)"
# Sin los \r: un .env guardado con saltos de Windows no debe fallar.
# shellcheck disable=SC1090
. <(tr -d '\r' < "$_aqui/.env")

# Estos valores llegan a la línea de comandos de ssh: solo se admiten caracteres simples.
_revisar() { [[ "${!1:-}" =~ $2 ]] || _error "completa o corrige $1 en despliegue/.env"; }
_revisar VPS_USUARIO '^[a-z_][a-z0-9_-]*$'
_revisar VPS_HOST '^[A-Za-z0-9][A-Za-z0-9.:-]*$'
_revisar VPS_PUERTO '^[0-9]{1,5}$'
[ "$((10#$VPS_PUERTO))" -ge 1 ] && [ "$((10#$VPS_PUERTO))" -le 65535 ] || _error "VPS_PUERTO debe estar entre 1 y 65535 en despliegue/.env"
_revisar VPS_RUTA '^/[A-Za-z0-9._/-]+$'

for _archivo in "${_publicar[@]}"; do [ -f "$_raiz/$_archivo" ] || _error "no existe $_raiz/$_archivo"; done

echo "Destino: $VPS_USUARIO@$VPS_HOST:$VPS_RUTA (puerto $VPS_PUERTO)"
printf '  %s\n' "${_publicar[@]}"
if [ "$_aplicar" -eq 0 ]; then
	echo "SIMULACIÓN: no se copió nada. Para copiar de verdad: bash despliegue/desplegar-vps.sh --aplicar"
	exit 0
fi

_ssh() { ssh -p "$VPS_PUERTO" "$VPS_USUARIO@$VPS_HOST" "$@"; }

# El respaldo queda en la carpeta personal, no en la del sitio: ahí cualquiera podría descargarlo.
_respaldo="respaldos/siluetas-ancestrales-$(date +%Y%m%d-%H%M%S).tar.gz"
echo "Respaldando en ~/$_respaldo lo que se va a reemplazar (si hay algo)..."
_ssh "set -e; mkdir -p ~/respaldos; (umask 022; mkdir -p '$VPS_RUTA'); cd '$VPS_RUTA'; set --; for f in ${_publicar[*]}; do if [ -f \$f ]; then set -- \"\$@\" \$f; fi; done; if [ \$# -gt 0 ]; then tar -czf ~/$_respaldo \"\$@\"; else echo 'Primera copia: nada que respaldar.'; fi"

echo "Copiando..."
# Los permisos los pone el umask, no el origen: como root, tar copiaría un 777 y cualquiera podría escribir en el sitio.
tar -C "$_raiz" -czf - "${_publicar[@]}" | _ssh "umask 022; tar --no-same-owner --no-same-permissions -xzf - -C '$VPS_RUTA'"
echo "Listo: abre galeria.html en el dominio que apunta a $VPS_RUTA."
