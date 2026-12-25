#!/usr/bin/env bash
# Copia mortalidad-historica al VPS. Sin argumentos solo simula; con --aplicar ejecuta.
# Antes de copiar respalda lo que ya haya en el destino. Nunca borra nada (sin rsync --delete).
# Uso: despliegue/desplegar-vps.sh [--aplicar]
set -euo pipefail

_aqui="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
_raiz="$(dirname "$_aqui")"
_aplicar=0

# Lo que se publica: la vista web y la biblioteca PHP con sus datos.
_origenes=(vista.html php/src datos)

_avisar() { printf '%s\n' "$*"; }
_fallar() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }

_leer_argumentos() {
	case "${1:-}" in
		"") ;;
		--aplicar) _aplicar=1 ;;
		*) _fallar "argumento desconocido: $1 (solo existe --aplicar)" ;;
	esac
}

_leer_configuracion() {
	[ -f "$_aqui/.env" ] || _fallar "falta despliegue/.env (copia despliegue/.env.ejemplo y complétalo)"
	# shellcheck disable=SC1091
	. "$_aqui/.env"
	for _v in DESTINO_SSH DESTINO_RUTA; do
		case "${!_v:-}" in
			""|*"<<COMPLETAR"*) _fallar "completa $_v en despliegue/.env" ;;
			*"'"*) _fallar "$_v no puede llevar comillas simples (se usan en las órdenes remotas)" ;;
		esac
	done
}

_comprobar_origenes() {
	for _o in "${_origenes[@]}"; do
		[ -e "$_raiz/$_o" ] || _fallar "no existe $_o en $_raiz"
	done
}

# Ejecuta el comando solo con --aplicar; si no, lo muestra.
_ejecutar() {
	if [ "$_aplicar" -eq 1 ]; then
		"$@"
	else
		_avisar "[simulación] $*"
	fi
}

_respaldar_destino() {
	local _sello
	_sello="$(date +%Y%m%d-%H%M%S)"
	local _remoto="if [ -d '$DESTINO_RUTA' ]; then cp -a '$DESTINO_RUTA' '$DESTINO_RUTA.respaldo-$_sello'; fi"
	_avisar "Respaldo previo: $DESTINO_RUTA -> $DESTINO_RUTA.respaldo-$_sello (si existe)"
	_ejecutar ssh "$DESTINO_SSH" "$_remoto"
}

_copiar() {
	local _opciones=(-a --itemize-changes)
	[ "$_aplicar" -eq 1 ] || _opciones+=(--dry-run)
	_ejecutar ssh "$DESTINO_SSH" "mkdir -p '$DESTINO_RUTA'"
	if [ "$_aplicar" -eq 1 ]; then
		(cd "$_raiz" && rsync "${_opciones[@]}" --relative "${_origenes[@]}" "$DESTINO_SSH:$DESTINO_RUTA/")
	else
		# En la simulación el destino puede no existir todavía (el mkdir solo se mostró): que no la corte.
		(cd "$_raiz" && rsync "${_opciones[@]}" --relative "${_origenes[@]}" "$DESTINO_SSH:$DESTINO_RUTA/") ||
			_avisar "AVISO: rsync no pudo simular (¿el destino aún no existe?). Con --aplicar se crea antes de copiar."
	fi
}

_leer_argumentos "$@"
_leer_configuracion
_comprobar_origenes
[ "$_aplicar" -eq 1 ] && _avisar "MODO APLICAR" || _avisar "MODO SIMULACIÓN (usa --aplicar para ejecutar)"
_respaldar_destino
_copiar
_avisar "Listo."
