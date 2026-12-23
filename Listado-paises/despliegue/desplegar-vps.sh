#!/usr/bin/env bash
# Copia la vista y los exportes de Listado-paises a una carpeta del VPS.
# Sin argumentos solo simula. Con --aplicar copia, y antes respalda lo que ya hay.
# Nunca borra nada del destino: no usa rsync --delete.
#
# Uso: despliegue/desplegar-vps.sh [--aplicar] [--destino RUTA]
#      (o la variable DESTINO). Si el VPS es remoto, corre este script en el VPS
#      después de subir la carpeta, o monta el destino con sshfs.
set -euo pipefail

AQUI="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ARCHIVOS=(vista.html priorizacion.csv exportes/paises.json exportes/paises.sql)
APLICAR=0
DESTINO="${DESTINO:-}"

# Escribe un mensaje con el modo (SIMULA o APLICA) al principio.
_msg() {
	printf '[%s] %s\n' "$([ "$APLICAR" -eq 1 ] && echo APLICA || echo SIMULA)" "$*"
}

# Ejecuta el comando solo con --aplicar; si no, lo muestra.
_ejecutar() {
	if [ "$APLICAR" -eq 1 ]; then
		"$@"
	else
		_msg "haría: $*"
	fi
}

_uso() {
	# La cabecera de este archivo: los comentarios hasta la primera línea de código.
	sed -n '2,/^[^#]/{/^#/{s/^# \{0,1\}//;p;};}' "${BASH_SOURCE[0]}"
}

while [ $# -gt 0 ]; do
	case "$1" in
		--aplicar) APLICAR=1 ;;
		--destino)
			case "${2:-}" in
				""|-*) echo "Falta la ruta tras --destino." >&2; exit 2 ;;
			esac
			DESTINO="$2"; shift ;;
		-h|--help) _uso; exit 0 ;;
		*) echo "Argumento desconocido: $1" >&2; _uso >&2; exit 2 ;;
	esac
	shift
done

# El destino no se inventa: hay que decirlo. Sin él, solo se simula.
if [ -z "$DESTINO" ]; then
	if [ "$APLICAR" -eq 1 ]; then
		echo "Falta el destino: usa --destino RUTA o la variable DESTINO." >&2
		exit 2
	fi
	DESTINO="<COMPLETAR_DESTINO>"
	_msg "no hay destino; se simula con $DESTINO"
fi

# Lo que se copia debe estar al día con los datos.
_msg "compruebo que lo generado está al día"
(cd "$AQUI" && python3 generar_tabla.py --comprobar >/dev/null)

for f in "${ARCHIVOS[@]}"; do
	[ -f "$AQUI/$f" ] || { echo "Falta $AQUI/$f" >&2; exit 1; }
done

# Respaldo de lo que ya está en el destino, antes de pisarlo.
RESPALDO="$DESTINO/.respaldo/$(date +%Y%m%d-%H%M%S)"
for f in "${ARCHIVOS[@]}"; do
	if [ -f "$DESTINO/$f" ]; then
		_ejecutar mkdir -p "$RESPALDO/$(dirname "$f")"
		_ejecutar cp -p "$DESTINO/$f" "$RESPALDO/$f"
	fi
done

for f in "${ARCHIVOS[@]}"; do
	_ejecutar mkdir -p "$DESTINO/$(dirname "$f")"
	_ejecutar cp "$AQUI/$f" "$DESTINO/$f"
done

_msg "listo: ${#ARCHIVOS[@]} archivos hacia $DESTINO"
[ "$APLICAR" -eq 1 ] || _msg "no se tocó nada; añade --aplicar para copiar"
