#!/usr/bin/env bash
# Actualiza url-routing en el VPS como lo describe docs/DESPLIEGUE.md (paso 9): respalda el código y las bases, trae el
# código, instala dependencias, migra y recarga PHP-FPM. Las funciones de apoyo están en ayudas-despliegue.sh.
#
# Sin argumentos SOLO SIMULA: imprime lo que haría y no cambia nada. Con --aplicar lo ejecuta.
# Se corre EN EL VPS, como root o con un usuario que pueda usar sudo. No copia archivos ni usa rsync: el código llega
# con `git pull --ff-only`. git y composer corren como el dueño del clon, sea quien sea quien lance el script.
# Lo único que borra son sus propias copias (bases-* y url-routing-*.tar.gz) de más de DIAS_COPIAS días.
#
# Variables opcionales (con su valor por omisión):
#	REPO=/var/www/php                         el clon del repositorio
#	CARPETA=url-routing                       la carpeta del proyecto dentro del clon
#	RESPALDOS=/var/backups/url-routing/despliegues
#	DIAS_COPIAS=30                            días que se guardan las copias hechas al desplegar
#	USUARIO_WEB=www-data                      quien copia las bases y ejecuta las migraciones
#	URL_LISTO=                                p. ej. https://tudominio.com/ready: se comprueba al final
set -euo pipefail

REPO="${REPO:-/var/www/php}"
CARPETA="${CARPETA:-url-routing}"
RESPALDOS="${RESPALDOS:-/var/backups/url-routing/despliegues}"
DIAS_COPIAS="${DIAS_COPIAS:-30}"
USUARIO_WEB="${USUARIO_WEB:-www-data}"
URL_LISTO="${URL_LISTO:-}"
APLICAR=0
DUENO=""
SELLO="$(date +%Y%m%d-%H%M%S)"

# shellcheck source=ayudas-despliegue.sh
. "$(dirname "${BASH_SOURCE[0]}")/ayudas-despliegue.sh"

_respaldar() {
	local archivo="$RESPALDOS/url-routing-$SELLO.tar.gz" padre
	padre="$(dirname "$RESPALDOS")"
	_decir "Respaldo previo del código (sin vendor/, con .env y var/): $archivo"
	# Ahí mismo escribe el cron de copias, como www-data: si la carpeta falta, nace suya y no de root.
	[ -d "$padre" ] || _ejecutar _como_root install -d -o "$USUARIO_WEB" -m 700 "$padre"
	_ejecutar _como_root mkdir -p "$RESPALDOS"
	# umask 077: el respaldo trae .env y las bases, que no debe leer cualquiera.
	if [ "$APLICAR" -eq 1 ]; then
		( umask 077; _como_root tar -czf "$archivo" --exclude="$CARPETA/vendor" -C "$REPO" "$CARPETA" )
	else
		_decir "[simulación] _como_root tar -czf $archivo --exclude=$CARPETA/vendor -C $REPO $CARPETA"
	fi
}

# Las bases de los dos sitios, estén donde digan los DB_DSN_* (PostgreSQL o un SQLite fuera de la carpeta), antes de
# migrar. Cada despliegue en su carpeta, para que el segundo del día no pise la copia del primero. Si falla, no se
# sigue. COPIAS_ENVIAR vacío: esta copia no sale del servidor, donde pisaría la copia diaria del mismo nombre.
_respaldar_bases() {
	local bases="$RESPALDOS/bases-$SELLO"
	_decir "Copia previa de las bases: $bases"
	_ejecutar _como_root install -d -o "$USUARIO_WEB" -m 700 "$bases"
	( cd "$REPO/$CARPETA" && _ejecutar _como_web env COPIAS_ENVIAR= php bin/copias.php --destino="$bases" )
}

# Las copias propias de más de DIAS_COPIAS días, las dos clases: el .tar.gz también lleva .env y var/. Va después de
# hacer las nuevas, para no quedarse sin ninguna si una falla.
_borrar_viejas() {
	local dias="+$((DIAS_COPIAS - 1))"
	_ejecutar _como_root find "$RESPALDOS" -mindepth 1 -maxdepth 1 -type d -name 'bases-*' -mtime "$dias" -exec rm -rf {} +
	_ejecutar _como_root find "$RESPALDOS" -mindepth 1 -maxdepth 1 -type f -name 'url-routing-*.tar.gz' -mtime "$dias" -delete
}

_main() {
	[ "${1:-}" = "--aplicar" ] && APLICAR=1
	[ -d "$REPO/.git" ] || _fallar "$REPO no es un clon de git (REPO=...)."
	[ -d "$REPO/$CARPETA" ] || _fallar "no existe $REPO/$CARPETA (CARPETA=...)."
	DUENO="$(stat -c %U "$REPO")"
	if [ "$APLICAR" -eq 1 ]; then
		_decir "== APLICANDO =="
	else
		_decir "== SIMULACIÓN (usa --aplicar para ejecutar) =="
	fi
	_decir "El clon es de «$DUENO»: git y composer corren con ese usuario."

	_respaldar
	_respaldar_bases
	_borrar_viejas
	_ejecutar _como_dueno git -C "$REPO" pull --ff-only
	( cd "$REPO/$CARPETA" && _ejecutar _como_dueno composer install --no-dev --optimize-autoloader )
	for sitio in genealogy pos; do
		( cd "$REPO/$CARPETA" && _ejecutar _como_web php bin/migrate.php "$sitio" )
	done
	local servicio
	servicio="$(_servicio_php || true)"
	if [ -n "$servicio" ]; then
		_ejecutar _como_root systemctl reload "$servicio"
	elif [ "$APLICAR" -eq 1 ]; then
		_fallar "no encuentro un servicio php*-fpm (systemctl list-unit-files 'php*-fpm*')."
	else
		_decir "[simulación] aviso: aquí no hay un servicio php*-fpm; con --aplicar el script se detendría en este paso."
	fi
	[ -z "$URL_LISTO" ] || _ejecutar curl -fsS "$URL_LISTO"
	_decir "Listo."
}

_main "$@"
