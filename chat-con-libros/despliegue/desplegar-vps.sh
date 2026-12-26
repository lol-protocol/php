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
	# Se lee como datos y no con «source»: bash tomaría un <<COMPLETAR_…>> sin completar (el de la clave, por ejemplo) por un
	# «here-document», y fallaría sin decir qué falta. Se aceptan comillas y un comentario detrás del valor.
	# Un .env hecho en Windows trae \r\n: se quitan los \r para que no queden pegados a los valores.
	while IFS= read -r _linea || [ -n "$_linea" ]; do
		[[ "$_linea" =~ ^[[:space:]]*(export[[:space:]]+)?(VPS_USUARIO|VPS_HOST|VPS_PUERTO|VPS_RUTA)=(.*)$ ]] || continue
		_nombre="${BASH_REMATCH[2]}"
		_valor="${BASH_REMATCH[3]}"
		if [[ "$_valor" =~ ^\"([^\"]*)\" || "$_valor" =~ ^\'([^\']*)\' ]]; then
			_valor="${BASH_REMATCH[1]}"
		else
			_valor="${_valor%%[[:space:]]*}"
		fi
		printf -v "$_nombre" '%s' "$_valor"
	done < <(tr -d '\r' < "$_aqui/.env")
	for _v in VPS_USUARIO VPS_HOST VPS_PUERTO VPS_RUTA; do
		case "${!_v:-}" in
			""|"<<COMPLETAR_"*) echo "Completa $_v en .env." >&2; exit 1 ;;
		esac
	done
}

_cargar_env
# Sin barras al final: con una, el respaldo caería dentro de la propia carpeta y cada uno copiaría los anteriores.
while [[ "$VPS_RUTA" == ?*/ ]]; do VPS_RUTA="${VPS_RUTA%/}"; done
# «~/chat» es la carpeta personal del VPS; una ruta sin «/» delante parte de ahí, y entre comillas «~» no se expandiría.
VPS_RUTA="${VPS_RUTA#\~/}"
# Tiene que ser una carpeta propia: en la personal o en la raíz se mezclaría con lo demás, y el respaldo no la cubriría.
case "$VPS_RUTA" in
	""|"/"|"~"|"."|".."|/root|/home|"/home/$VPS_USUARIO") echo "VPS_RUTA debe ser una carpeta propia, como ~/chat-con-libros." >&2; exit 1 ;;
	# Con «..» acabaría en otra carpeta, y «$HOME» no se expande: crearía una con ese nombre. Una comilla rompería el comando del respaldo.
	../*|*/..|*/../*|*'$'*|*\'*) echo "VPS_RUTA no puede llevar «..», «\$» ni comillas: escribe la ruta completa o ~/chat-con-libros." >&2; exit 1 ;;
esac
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
