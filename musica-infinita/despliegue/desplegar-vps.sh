#!/usr/bin/env bash
# Publica la aplicación de musica-infinita/ en una carpeta (por ejemplo, la del servidor web).
#
# Uso:
#	desplegar-vps.sh <carpeta-destino>             solo simula, no cambia nada
#	desplegar-vps.sh <carpeta-destino> --aplicar   respalda y copia
#
# Solo copia la aplicación (index.html, css/*.css y js/*.js): nada personal que haya en la carpeta.
# Antes respalda el destino en ~/respaldos (o en la carpeta de RESPALDOS) y nunca borra archivos.
set -euo pipefail

_uso() {
	sed -n '2,9p' "$0" | sed 's/^# \{0,1\}//'
	exit "${1:-1}"
}

_fallar() {
	echo "$1" >&2
	exit 1
}

_origen() {
	cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P
}

# ¿La ruta $1 es la carpeta $2 o está dentro de ella?
_dentro() {
	[[ "$1/" == "${2%/}/"* ]]
}

# La lista cerrada de lo que se publica, relativa al origen.
_publicables() {
	(cd "$1" && printf '%s\n' index.html css/*.css js/*.js)
}

_respaldar() {
	local destino="$1" archivo="$2"
	[[ -d "$destino" && -n "$(ls -A "$destino")" ]] || return 0
	# el respaldo puede llevar cosas que ya estaban publicadas por error: solo lo lee quien despliega
	(umask 077 && mkdir -p "$(dirname "$archivo")" && tar -czf "$archivo" -C "$destino" .)
	echo "Respaldo: $archivo"
}

# El servidor web tiene que poder leer lo copiado aunque el origen o el umask sean restrictivos.
_dar_lectura() {
	local destino="$1" f
	shift
	chmod a+rx "$destino" "$destino/css" "$destino/js"
	for f in "$@"; do
		chmod a+r "$destino/$f"
	done
}

main() {
	local destino="${1:-}" modo="${2:-}"
	[[ "$destino" == "-h" || "$destino" == "--help" ]] && _uso 0
	[[ -n "$destino" ]] || _uso 1
	[[ -z "$modo" || "$modo" == "--aplicar" ]] || _uso 1

	local origen respaldos archivo
	origen="$(_origen)"
	[[ -f "$origen/index.html" ]] || _fallar "No encuentro index.html en $origen."
	destino="$(realpath -m -- "$destino")"
	respaldos="$(realpath -m -- "${RESPALDOS:-$HOME/respaldos}")"
	_dentro "$destino" "$origen" && _fallar "El destino no puede ser la carpeta de origen ni estar dentro: $destino"
	_dentro "$respaldos" "$destino" && _fallar "Los respaldos quedarían publicados dentro del destino. Indica otra carpeta: RESPALDOS=..."
	archivo="$respaldos/$(basename "$destino")-$(date +%Y%m%d-%H%M%S).tar.gz"

	local -a lista
	mapfile -t lista < <(_publicables "$origen")

	if [[ "$modo" != "--aplicar" ]]; then
		echo "SIMULACIÓN (no se cambia nada). Para aplicar, agrega --aplicar."
		echo "Origen:    $origen/"
		echo "Destino:   $destino/"
		echo "Respaldos: $respaldos/"
		printf 'se copiaría: %s\n' "${lista[@]}"
		exit 0
	fi

	_respaldar "$destino" "$archivo"
	mkdir -p "$destino"
	tar -C "$origen" -cf - -- "${lista[@]}" | tar -C "$destino" -xf -
	_dar_lectura "$destino" "${lista[@]}"
	echo "Listo: $destino/"
}

main "$@"
