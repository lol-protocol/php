#!/usr/bin/env bash
# Copia Parsing-fb-in-mas/ y defamatory-content-review/ a un VPS Ubuntu.
# Sin argumentos solo SIMULA; con --aplicar copia de verdad.
# Respalda antes de copiar. Nunca borra nada del VPS (no usa rsync ni --delete).
# Se corre desde Git Bash o WSL en Windows (necesita bash, tar y ssh).
set -euo pipefail

_aqui="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
_raiz="$(cd "$_aqui/../.." && pwd)"
_carpetas=(Parsing-fb-in-mas defamatory-content-review)
_aplicar=0

_error() { echo "ERROR: $*" >&2; exit 1; }

case "${1:-}" in
	"") ;;
	--aplicar) _aplicar=1 ;;
	*) _error "uso: desplegar-vps.sh [--aplicar]" ;;
esac

[ -f "$_aqui/.env" ] || _error "falta despliegue/.env (copia .env.ejemplo y completa los valores)"
# shellcheck disable=SC1090,SC1091
# Se quitan los \r por si el .env se editó en Windows (Bloc de notas): sin esto cada valor quedaría con un \r pegado.
. <(tr -d '\r' < "$_aqui/.env")
for _v in VPS_USUARIO VPS_HOST VPS_PUERTO VPS_RUTA; do
	_valor="${!_v:-}"
	case "$_valor" in ""|*"<<COMPLETAR"*) _error "completa $_v en despliegue/.env" ;; esac
done
# La ruta del VPS tiene que ser absoluta: un "~" se expande en TU equipo al cargar el .env, y entre comillas crea una carpeta llamada "~".
case "$VPS_RUTA" in /*) ;; *) _error "VPS_RUTA debe ser una ruta absoluta del VPS (empieza por /), sin ~: p. ej. /home/$VPS_USUARIO/genealogia" ;; esac
case "$VPS_RUTA/" in "$HOME"/*) echo "AVISO: VPS_RUTA empieza por tu carpeta personal local ($HOME). Si escribiste ~, se expandió en tu equipo: usa la ruta absoluta del VPS." >&2 ;; esac
case "$VPS_PUERTO" in ""|*[!0-9]*) _error "VPS_PUERTO debe ser un número (el puerto ssh, normalmente 22)" ;; esac
for _c in "${_carpetas[@]}"; do [ -d "$_raiz/$_c" ] || _error "no existe $_raiz/$_c"; done

# Todo viaja en un solo tar: no se necesita rsync y lo que ya existe en el VPS solo se sobrescribe, no se borra.
_empaquetar() {
	tar -C "$_raiz" --exclude=vendor --exclude=.phpunit.cache --exclude=node_modules --exclude=.git \
		--exclude=despliegue/.env -czf - "${_carpetas[@]}"
}
_ssh() { ssh -p "$VPS_PUERTO" "$VPS_USUARIO@$VPS_HOST" "$@"; }

_archivos="$(_empaquetar | tar -tzf - | grep -vc '/$' || true)"
echo "Destino: $VPS_USUARIO@$VPS_HOST:$VPS_RUTA (puerto $VPS_PUERTO)"
echo "Carpetas: ${_carpetas[*]} · $_archivos archivos"
if [ "$_aplicar" -eq 0 ]; then
	echo "SIMULACION: no se copió nada. Para copiar de verdad: $0 --aplicar"
	exit 0
fi

_marca="$(date +%Y%m%d-%H%M%S)"
echo "Respaldando lo que ya hay en el VPS (si hay algo) en $VPS_RUTA/respaldos/$_marca.tar.gz"
_ssh "mkdir -p '$VPS_RUTA/respaldos' && cd '$VPS_RUTA' && _e=''; for d in ${_carpetas[*]}; do [ -d \"\$d\" ] && _e=\"\$_e \$d\"; done; [ -z \"\$_e\" ] || tar -czf 'respaldos/$_marca.tar.gz' \$_e"
echo "Copiando..."
_empaquetar | _ssh "mkdir -p '$VPS_RUTA' && tar -xzf - -C '$VPS_RUTA'"
echo "Comprobando en el VPS (php pruebas/ejecutar.php)..."
_ssh "cd '$VPS_RUTA/Parsing-fb-in-mas' && php pruebas/ejecutar.php | tail -1" || echo "AVISO: no se pudo correr la prueba (¿falta php8.3-cli, php8.3-mbstring o php8.3-xml?)"
echo "Listo."
