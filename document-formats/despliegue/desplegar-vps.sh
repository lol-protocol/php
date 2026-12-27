#!/usr/bin/env bash
# Copia la demo de document-formats/ (app/ y las cuatro carpetas de datos) a una carpeta del servidor web.
#
# Uso:
#	desplegar-vps.sh                               solo simula, con un destino de ejemplo
#	desplegar-vps.sh <carpeta-destino>             solo simula, no cambia nada
#	desplegar-vps.sh <carpeta-destino> --aplicar   respalda y copia
#
# El respaldo va fuera del destino, para que no se pueda descargar desde la web: en
# ~/respaldos-document-formats, o en la carpeta de la variable RESPALDOS. Nunca borra archivos del destino.
set -euo pipefail

_CARPETAS=(app countries formats devices specs)	# la demo lee los datos desde ../, así que van juntas
_DESTINO_DE_EJEMPLO=/var/www/document-formats

_uso() {
	sed -n '2,10p' "$0" | sed 's/^# \{0,1\}//'
	exit "${1:-1}"
}

_origen() {
	cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd
}

_respaldar() {
	local destino="$1" carpeta="${RESPALDOS:-$HOME/respaldos-document-formats}" archivo
	[[ -d "$destino" && -n "$(ls -A "$destino")" ]] || return 0
	mkdir -p "$carpeta"
	case "$(realpath "$carpeta")/" in
		"$(realpath "$destino")"/*) echo "La carpeta de respaldos no puede estar dentro del destino." >&2; exit 1 ;;
	esac
	archivo="$carpeta/respaldo-$(date +%Y%m%d-%H%M%S)-$$.tar.gz"
	(umask 077 && tar -czf "$archivo" -C "$destino" .)
	echo "Respaldo: $archivo"
}

main() {
	local destino="${1:-}" modo="${2:-}" origen
	[[ "$destino" == "-h" || "$destino" == "--help" ]] && _uso 0
	[[ "$destino" != -* && $# -le 2 ]] || _uso 1	# «--aplicar» sin carpeta: no se adivina dónde copiar
	[[ -z "$modo" || "$modo" == "--aplicar" ]] || _uso 1
	if [[ -z "$destino" ]]; then
		destino="$_DESTINO_DE_EJEMPLO"
		echo "Sin carpeta de destino: uso $destino como ejemplo."
	fi
	origen="$(_origen)"
	[[ -f "$origen/app/index.html" ]] || { echo "No encuentro app/index.html en $origen." >&2; exit 1; }

	if [[ "$modo" != "--aplicar" ]]; then
		echo "SIMULACIÓN (no se cambia nada). Para aplicar, agrega --aplicar."
		echo "Destino: $destino/"
		(cd "$origen" && find "${_CARPETAS[@]}" -type f | sort | sed 's/^/se copiaría: /')
		return 0
	fi

	_respaldar "$destino"
	mkdir -p "$destino"
	tar -C "$origen" -cf - "${_CARPETAS[@]}" | tar -C "$destino" -xf -
	echo "Listo: $destino/ (la demo está en app/)"
}

main "$@"
