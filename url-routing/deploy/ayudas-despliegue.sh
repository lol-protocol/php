#!/usr/bin/env bash
# Las funciones de apoyo de desplegar-vps.sh. No se ejecuta solo: el script lo carga con «.».
# Usa la variable APLICAR (0 simula, 1 ejecuta) y USUARIO_WEB y DUENO, que define quien lo carga.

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

# Como otro usuario: directo si ya lo somos, con sudo si no.
_como() {
	local usuario="$1"
	shift
	if [ "$(id -un)" = "$usuario" ]; then
		"$@"
	else
		sudo -H -u "$usuario" "$@"
	fi
}

_como_web() { _como "$USUARIO_WEB" "$@"; }

# Como el dueño del clon: git se niega a tocar el repositorio de otro usuario y composer no podría escribir en vendor/.
_como_dueno() { _como "$DUENO" "$@"; }

# Como root: directo si ya lo somos, con sudo si no.
_como_root() {
	if [ "$(id -u)" -eq 0 ]; then
		"$@"
	else
		sudo "$@"
	fi
}

# El servicio de PHP-FPM lleva la versión en el nombre (php8.3-fpm en Ubuntu 24.04): se busca el que hay.
_servicio_php() {
	systemctl list-unit-files --no-legend 'php*-fpm.service' 2>/dev/null | awk 'NR==1 {print $1}' | sed 's/\.service$//'
}
