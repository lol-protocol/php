#!/usr/bin/env bash
# Copia esta librería a su carpeta en el VPS, con respaldo previo. Se corre EN el VPS, desde la copia subida.
# Uso:    bash despliegue/desplegar-vps.sh [--destino=RUTA] [--respaldos=RUTA] [--aplicar]
#   --destino    carpeta de la librería en el VPS (con --aplicar es obligatoria; sin él se simula con /var/www/moderacion)
#   --respaldos  dónde queda el .tar.gz de lo que había antes (por omisión /var/backups/moderacion-despliegue)
#   --aplicar    ejecuta: respalda el destino y copia. Sin esto SOLO SIMULA
# Nunca borra nada del destino (no usa rsync --delete) ni toca su .env ni su vendor/.
# No corre Composer ni configura nginx: al terminar imprime los pasos que siguen.
set -euo pipefail

# Muestra el encabezado de este archivo como ayuda.
_uso() { sed -n '2,8p' "$0"; }

# Imprime un error y sale.
_fallar() { echo "❌ $*" >&2; exit 1; }

# Exige que un programa exista, y dice cómo instalarlo en Ubuntu.
_exigir() { command -v "$1" >/dev/null 2>&1 || _fallar "Falta '$1': sudo apt install $1"; }

# Dice si la carpeta $1 es $2 o está dentro; realpath -m resuelve enlaces aunque la carpeta no exista todavía.
_dentro() {
	local _hija _madre
	_hija="$(realpath -m -- "$1")"
	_madre="$(realpath -m -- "$2")"
	case "${_hija%/}/" in "${_madre%/}/"*) return 0 ;; esac
	return 1
}

# Guarda lo que hay en el destino antes de copiar encima. Puede traer un .env: solo lo lee quien despliega (600).
_respaldar() {
	if [ ! -d "$DESTINO" ] || [ -z "$(ls -A "$DESTINO")" ]; then
		echo "ℹ️  El destino está vacío o no existe: no hay nada que respaldar"
		return
	fi
	local _archivo
	_archivo="$RESPALDOS/moderacion-$(date +%Y%m%d-%H%M%S).tar.gz"
	(umask 077 && mkdir -p "$RESPALDOS" && tar -czf "$_archivo" --exclude=./vendor -C "$DESTINO" .)
	tar -tzf "$_archivo" >/dev/null || _fallar "El respaldo $_archivo no se puede leer: no copio nada"
	echo "💾 Respaldo: $_archivo"
}

APLICAR=0
DESTINO=""
RESPALDOS="/var/backups/moderacion-despliegue"
for _arg in "$@"; do
	case "$_arg" in
		--aplicar) APLICAR=1 ;;
		--destino=*) DESTINO="${_arg#--destino=}" ;;
		--respaldos=*) RESPALDOS="${_arg#--respaldos=}" ;;
		-h | --help) _uso; exit 0 ;;
		*) _fallar "Argumento desconocido: $_arg (usa --help)" ;;
	esac
done

ORIGEN="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
[ -f "$ORIGEN/public/moderar.php" ] || _fallar "No parece la librería: falta $ORIGEN/public/moderar.php"
if [ "$APLICAR" = 1 ] && [ -z "$DESTINO" ]; then
	_fallar "Con --aplicar hay que decir --destino=RUTA (no se adivina dónde copiar)"
fi
DESTINO="${DESTINO:-/var/www/moderacion}"
_exigir rsync
_exigir tar

# Carpetas que se pisan: el proyecto se copiaría dentro de sí mismo, o el respaldo quedaría en la carpeta publicada.
_dentro "$DESTINO" "$ORIGEN" && _fallar "El destino ($DESTINO) está dentro de lo que se copia ($ORIGEN)"
_dentro "$ORIGEN" "$DESTINO" && _fallar "Lo que se copia ($ORIGEN) está dentro del destino ($DESTINO)"
_dentro "$RESPALDOS" "$DESTINO" && _fallar "Los respaldos ($RESPALDOS) no pueden quedar dentro del destino"
_dentro "$RESPALDOS" "$ORIGEN" && _fallar "Los respaldos ($RESPALDOS) no pueden quedar dentro de lo que se copia"

# Lo que no se copia: vendor/ lo arma Composer en el servidor, y las pruebas y lo obsoleto no hacen falta allí.
EXCLUIR=(--exclude=.git --exclude=/.env --exclude=/vendor --exclude=/tests --exclude=/_Garbage
	--exclude=/.phpunit.cache --exclude=/coverage)

if [ "$APLICAR" = 0 ]; then
	echo "🔎 SIMULACIÓN (no se escribe nada): $ORIGEN -> $DESTINO"
	# Se compara contra una carpeta vacía si el destino no existe: rsync falla cuando tampoco existe la que lo contiene.
	_contra="$DESTINO"
	[ -d "$DESTINO" ] || _contra="$(mktemp -d)"
	rsync -a --dry-run --itemize-changes "${EXCLUIR[@]}" "$ORIGEN/" "$_contra/"
	[ "$_contra" = "$DESTINO" ] || rmdir "$_contra"
	echo "👉 Para ejecutar: bash $0 --destino=$DESTINO --aplicar"
	exit 0
fi

_respaldar
mkdir -p "$DESTINO"
rsync -a --itemize-changes "${EXCLUIR[@]}" "$ORIGEN/" "$DESTINO/"
echo "✅ Copiado a $DESTINO. Siguen, en esa carpeta:"
echo "  1. php -m | grep -E 'mbstring|ctype'   # tienen que salir las dos"
echo "  2. composer install --no-dev --optimize-autoloader"
echo "  3. En nginx, publicar SOLO public/moderar.php (README, «Antes de publicarlo»)"
