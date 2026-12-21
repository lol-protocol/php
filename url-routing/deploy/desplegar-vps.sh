#!/usr/bin/env bash
# Actualiza url-routing en el VPS como lo describe docs/DESPLIEGUE.md (paso 9): respalda, trae el código,
# instala dependencias, migra y recarga PHP-FPM.
#
# Sin argumentos SOLO SIMULA: imprime lo que haría y no cambia nada. Con --aplicar lo ejecuta.
# Se corre EN EL VPS (con un usuario que pueda usar sudo; el respaldo lo pide solo si no eres root). No copia archivos ni usa rsync: el código llega
# con `git pull --ff-only`, así que nunca borra nada que no sea suyo.
#
# Variables opcionales (con su valor por omisión):
#	REPO=/var/www/php                         el clon del repositorio
#	CARPETA=url-routing                       la carpeta del proyecto dentro del clon
#	RESPALDOS=/var/backups/url-routing/despliegues
#	USUARIO_WEB=www-data                      quien ejecuta las migraciones
#	URL_LISTO=                                p. ej. https://tudominio.com/ready: se comprueba al final
set -euo pipefail

REPO="${REPO:-/var/www/php}"
CARPETA="${CARPETA:-url-routing}"
RESPALDOS="${RESPALDOS:-/var/backups/url-routing/despliegues}"
USUARIO_WEB="${USUARIO_WEB:-www-data}"
URL_LISTO="${URL_LISTO:-}"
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

# Como el usuario de la web: directo si ya lo somos, con sudo si no.
_como_web() {
	if [ "$(id -un)" = "$USUARIO_WEB" ]; then
		"$@"
	else
		sudo -u "$USUARIO_WEB" "$@"
	fi
}

# Como root: directo si ya lo somos, con sudo si no. El respaldo escribe en /var/backups y lee el .env (root:www-data).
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

_respaldar() {
	local archivo
	archivo="$RESPALDOS/url-routing-$(date +%Y%m%d-%H%M%S).tar.gz"
	_decir "Respaldo previo (sin vendor/, con .env y var/): $archivo"
	_ejecutar _como_root mkdir -p "$RESPALDOS"
	# umask 077: el respaldo trae .env y las bases, que no debe leer cualquiera.
	if [ "$APLICAR" -eq 1 ]; then
		( umask 077; _como_root tar -czf "$archivo" --exclude="$CARPETA/vendor" -C "$REPO" "$CARPETA" )
	else
		_decir "[simulación] _como_root tar -czf $archivo --exclude=$CARPETA/vendor -C $REPO $CARPETA"
	fi
}

_main() {
	[ "${1:-}" = "--aplicar" ] && APLICAR=1
	[ -d "$REPO/.git" ] || _fallar "$REPO no es un clon de git (REPO=...)."
	[ -d "$REPO/$CARPETA" ] || _fallar "no existe $REPO/$CARPETA (CARPETA=...)."
	[ "$APLICAR" -eq 1 ] && _decir "== APLICANDO ==" || _decir "== SIMULACIÓN (usa --aplicar para ejecutar) =="

	_respaldar
	_ejecutar git -C "$REPO" pull --ff-only
	( cd "$REPO/$CARPETA" && _ejecutar composer install --no-dev --optimize-autoloader )
	for sitio in genealogy pos; do
		( cd "$REPO/$CARPETA" && _ejecutar _como_web php bin/migrate.php "$sitio" )
	done
	local servicio
	servicio="$(_servicio_php || true)"
	if [ -n "$servicio" ]; then
		_ejecutar sudo systemctl reload "$servicio"
	elif [ "$APLICAR" -eq 1 ]; then
		_fallar "no encuentro un servicio php*-fpm (systemctl list-unit-files 'php*-fpm*')."
	else
		_decir "[simulación] aviso: aquí no hay un servicio php*-fpm; con --aplicar el script se detendría en este paso."
	fi
	[ -z "$URL_LISTO" ] || _ejecutar curl -fsS "$URL_LISTO"
	_decir "Listo."
}

_main "$@"
