#!/usr/bin/env bash
# Copia web-animations/ a una carpeta de destino (por ejemplo, la del servidor web).
#
# Uso:
#	desplegar-vps.sh                               solo simula, con un destino de ejemplo
#	desplegar-vps.sh <carpeta-destino>             solo simula, no cambia nada
#	desplegar-vps.sh <carpeta-destino> --aplicar   respalda y copia
#
# Respalda el destino antes de copiar y nunca borra archivos del destino (solo agrega y sobrescribe).
# El respaldo va a ~/respaldos-web-animations (o a la carpeta que diga RESPALDOS), nunca junto al destino:
# ahí podría quedar dentro de la web y cualquiera podría descargarlo.
set -euo pipefail

# Qué no se copia: lo que solo sirve para desarrollar, probar o construir, y las notas internas. README.md y
# docs/guides/ sí van: el pie de la galería los enlaza.
_EXCLUIR=(--exclude=node_modules --exclude=tests --exclude=bin --exclude=despliegue --exclude=.git
	--exclude=manifiesto.tsv --exclude=package.json --exclude=package-lock.json --exclude=.gitignore
	--exclude=_Garbage --exclude=docs/testing --exclude=docs/analysis --exclude='./0[0-9]-*.md')
_DESTINO_DE_EJEMPLO=/var/www/animaciones

_uso() {
	sed -n '2,11p' "$0" | sed 's/^# \{0,1\}//'
	exit "${1:-1}"
}

_origen() {
	cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd
}

main() {
	local destino="${1:-}" modo="${2:-}"
	[[ "$destino" == "-h" || "$destino" == "--help" ]] && _uso 0
	[[ "$destino" != -* ]] || _uso 1	# «--aplicar» sin carpeta: no se adivina dónde copiar
	if [[ -z "$destino" ]]; then
		[[ -z "$modo" ]] || _uso 1
		destino="$_DESTINO_DE_EJEMPLO"
		echo "Sin carpeta de destino: uso $destino como ejemplo."
	fi
	[[ -z "$modo" || "$modo" == "--aplicar" ]] || _uso 1

	local origen
	origen="$(_origen)"
	[[ -f "$origen/src/animations/index.html" ]] || { echo "No encuentro src/animations/index.html en $origen." >&2; exit 1; }

	if [[ "$modo" != "--aplicar" ]]; then
		echo "SIMULACIÓN (no se cambia nada). Para aplicar, agrega --aplicar."
		echo "Origen:  $origen/"
		echo "Destino: $destino/"
		tar -C "$origen" "${_EXCLUIR[@]}" -cf - . | tar -tf - | grep -v '/$' | sed 's#^\./#se copiaría: #'
		exit 0
	fi

	if [[ -d "$destino" && -n "$(ls -A "$destino")" ]]; then
		local carpeta respaldo
		carpeta="${RESPALDOS:-$HOME/respaldos-web-animations}"
		if [[ "$(realpath -m "$carpeta")/" == "$(realpath -m "$destino")/"* ]]; then
			echo "La carpeta de respaldos ($carpeta) está dentro del destino: elige otra con RESPALDOS." >&2
			exit 1
		fi
		(umask 077 && mkdir -p "$carpeta")
		respaldo="$carpeta/$(basename "$destino")-$(date +%Y%m%d-%H%M%S).tar.gz"
		(umask 077 && tar -czf "$respaldo" -C "$destino" .)
		echo "Respaldo: $respaldo"
	fi
	(umask 022 && mkdir -p "$destino")
	# Todo queda legible para el servidor web, y las carpetas que ya existían conservan sus permisos y su dueño.
	tar -C "$origen" "${_EXCLUIR[@]}" --mode='a+rX' -cf - . | tar -C "$destino" --no-overwrite-dir --no-same-owner -pxf -
	echo "Listo: $destino/"
}

main "$@"
