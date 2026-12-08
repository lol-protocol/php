#!/usr/bin/env bash
# Copia phone-directory/ y defamatory-content-review/ (las dos juntas: composer enlaza la hermana) a un VPS Ubuntu.
#
# Uso:
#	./despliegue/desplegar-vps.sh            solo SIMULA: muestra lo que haría y no toca nada ni se conecta
#	./despliegue/desplegar-vps.sh --aplicar  lo ejecuta (por ssh y rsync)
#
# Antes de copiar respalda en el VPS lo que ya exista. Nunca usa `rsync --delete`: no borra nada del servidor.
# Los datos del VPS van en variables de entorno; los <<COMPLETAR_...>> son datos que faltan y bloquean --aplicar.
set -euo pipefail

VPS_HOST="${VPS_HOST:-<<COMPLETAR_VPS_HOST>>}"
VPS_USUARIO="${VPS_USUARIO:-<<COMPLETAR_VPS_USUARIO>>}"
VPS_RUTA="${VPS_RUTA:-<<COMPLETAR_VPS_RUTA>>}" # carpeta del VPS que tendrá las dos carpetas, sin barra al final

_aplicar=0
_carpetas=(phone-directory defamatory-content-review)
_raiz="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
_destino="${VPS_USUARIO}@${VPS_HOST}"
_marca="$(date +%Y%m%d-%H%M%S)"

_avisar() { printf '%s\n' "$*"; }

# Con --aplicar corre el comando; sin él solo lo muestra.
_ejecutar() {
	if ((_aplicar)); then
		"$@"
	else
		_avisar "[simulación] $*"
	fi
}

# Con --aplicar no se sigue si falta algún dato del VPS.
_exigir_datos() {
	local _valor
	for _valor in "$VPS_HOST" "$VPS_USUARIO" "$VPS_RUTA"; do
		if [[ "$_valor" == *'<<COMPLETAR'* ]]; then
			((_aplicar)) && { _avisar "Faltan datos del VPS (VPS_HOST, VPS_USUARIO, VPS_RUTA): $_valor"; exit 1; }
			_avisar "Aviso: faltan datos del VPS ($_valor); para aplicar hay que completarlos."
		fi
	done
}

_respaldar() {
	local _carpeta="$1"
	_ejecutar ssh "$_destino" "if [ -d '${VPS_RUTA}/${_carpeta}' ]; then cp -a '${VPS_RUTA}/${_carpeta}' '${VPS_RUTA}/${_carpeta}.respaldo-${_marca}'; fi"
}

_copiar() {
	local _carpeta="$1"
	# Sin --delete. No viajan vendor/ (se instala allá), las bases .sqlite (datos de personas) ni el .env (claves).
	_ejecutar rsync -a --exclude 'vendor/' --exclude '*.sqlite*' --exclude '*.db' --exclude '.env' --exclude '.git/' \
		"${_raiz}/${_carpeta}/" "${_destino}:${VPS_RUTA}/${_carpeta}/"
}

_instalar_y_probar() {
	_ejecutar ssh "$_destino" "cd '${VPS_RUTA}/phone-directory' && composer install --no-dev --no-interaction"
	# Prueba de humo: la base en memoria comprueba que están pdo_sqlite y mbstring.
	_ejecutar ssh "$_destino" "cd '${VPS_RUTA}/phone-directory' && php bin/phonedir stats --dsn=sqlite::memory:"
}

_main() {
	local _carpeta
	[[ "${1:-}" == "--aplicar" ]] && _aplicar=1
	[[ -z "${1:-}" || "${1:-}" == "--aplicar" ]] || { _avisar "Uso: $0 [--aplicar]"; exit 2; }
	_avisar "Modo: $( ((_aplicar)) && echo APLICAR || echo SIMULACIÓN ) · destino: ${_destino}:${VPS_RUTA}"
	_exigir_datos
	_ejecutar ssh "$_destino" "mkdir -p '${VPS_RUTA}'"
	for _carpeta in "${_carpetas[@]}"; do _respaldar "$_carpeta"; _copiar "$_carpeta"; done
	_instalar_y_probar
	if ((_aplicar)); then
		_avisar "Listo. El .env (claves) no se copia: créalo en el VPS a partir de .env.ejemplo."
	else
		_avisar "Simulación terminada: no se tocó nada. Usa --aplicar para ejecutarlo."
	fi
}

_main "$@"
