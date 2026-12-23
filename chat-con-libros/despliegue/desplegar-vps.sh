#!/usr/bin/env bash
# Copia chat-con-libros al VPS. Sin argumentos solo simula; con --aplicar ejecuta.
# Respalda lo que hay en el VPS antes de copiar y nunca borra nada allá (sin rsync --delete).
set -euo pipefail

_aqui="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
_aplicar=0
[ "${1:-}" = "--aplicar" ] && _aplicar=1

# Lee los datos del VPS desde .env (ver .env.ejemplo).
_cargar_env() {
	[ -f "$_aqui/.env" ] || { echo "Falta $_aqui/.env (copia .env.ejemplo y complétalo)." >&2; exit 1; }
	set -a
	# Un .env hecho en Windows trae \r\n: se quitan los \r para que no queden pegados a los valores.
	# shellcheck disable=SC1090
	. <(tr -d '\r' < "$_aqui/.env")
	set +a
	for _v in VPS_USUARIO VPS_HOST VPS_PUERTO VPS_RUTA; do
		case "${!_v:-}" in
			""|"<<COMPLETAR_"*) echo "Completa $_v en .env." >&2; exit 1 ;;
		esac
	done
}

_cargar_env
# Sin la barra final: con ella, el respaldo caería dentro de la propia carpeta y cada uno copiaría los anteriores.
VPS_RUTA="${VPS_RUTA%/}"
_destino="$VPS_USUARIO@$VPS_HOST"
_ssh="ssh -p $VPS_PUERTO"
# Los libros propios y los secretos no se suben nunca.
_excluir=(--exclude '.env' --exclude 'datos/dinamicos/' --exclude 'vendor/' --exclude '.git/')

if [ "$_aplicar" -eq 0 ]; then
	echo "SIMULACIÓN (no se cambia nada). Usa --aplicar para ejecutar."
	rsync -avn "${_excluir[@]}" -e "$_ssh" "$_aqui/" "$_destino:$VPS_RUTA/"
	exit 0
fi

# Respaldo del VPS antes de copiar (si ya hay algo en la ruta). Sin los libros propios: este script
# nunca los toca (están excluidos y no se usa --delete), y así cada respaldo no duplica el disco.
# Si el respaldo falla, el script se detiene y no se copia nada.
_respaldo="$VPS_RUTA.respaldo-$(date +%Y%m%d-%H%M%S)"
$_ssh "$_destino" "if [ -d '$VPS_RUTA' ]; then rsync -a --exclude 'datos/dinamicos/' '$VPS_RUTA/' '$_respaldo/'; else mkdir -p '$VPS_RUTA'; fi"
rsync -av "${_excluir[@]}" -e "$_ssh" "$_aqui/" "$_destino:$VPS_RUTA/"
echo "Listo. Respaldo (si había algo): $_respaldo"
