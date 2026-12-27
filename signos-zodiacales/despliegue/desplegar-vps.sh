#!/usr/bin/env bash
# Copia signos-zodiacales a un VPS por SSH.
# Uso:  ./despliegue/desplegar-vps.sh             solo simula: no toca el servidor
#       ./despliegue/desplegar-vps.sh --aplicar   respalda el destino y copia
# Nunca borra nada del servidor: el respaldo es una copia y la copia solo agrega o sobrescribe.
# Necesita bash, ssh y tar (Ubuntu, WSL o Git Bash). Los datos del servidor van en despliegue/.env.
set -euo pipefail

_aqui="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
_origen="$(cd "$_aqui/.." && pwd)"
_aplicar=0

# Lo que nunca se sube: cachés, el repositorio y los secretos, con sus copias (.env.bak, .env~…).
_excluir=(--exclude=.git --exclude=__pycache__ --exclude=.ruff_cache --exclude='*.pyc' --exclude='.env*' --exclude='*~')

_fallar() { echo "❌ $*" >&2; exit 1; }

_leer_config() {
	[ -f "$_aqui/.env" ] || _fallar "Falta despliegue/.env: copia despliegue/.env.ejemplo y complétalo."
	# Se lee como texto (CLAVE=valor), no se ejecuta: así un valor raro no corre como comando.
	while IFS='=' read -r _clave _valor || [ -n "$_clave" ]; do
		_valor="${_valor%$'\r'}"; _valor="${_valor%\"}"; _valor="${_valor#\"}"  # quita el CR de Windows y las comillas
		case "$_clave" in
			VPS_HOST|VPS_USUARIO|VPS_RUTA|VPS_PUERTO|VPS_LLAVE) printf -v "$_clave" '%s' "$_valor" ;;
		esac
	done < "$_aqui/.env"
	VPS_HOST="${VPS_HOST:-}"; VPS_USUARIO="${VPS_USUARIO:-}"; VPS_RUTA="${VPS_RUTA:-}"
	VPS_PUERTO="${VPS_PUERTO:-22}"
	VPS_LLAVE="${VPS_LLAVE:-}"
	for _v in VPS_HOST VPS_USUARIO VPS_RUTA; do
		_valor="${!_v:-}"
		case "$_valor" in
			""|*"<<COMPLETAR"*) _fallar "$_v sin completar en despliegue/.env." ;;
		esac
	done
}

_validar() {
	[[ "$VPS_HOST" =~ ^[A-Za-z0-9.-]+$ ]] || _fallar "VPS_HOST no es un nombre ni una IP válidos."
	[[ "$VPS_USUARIO" =~ ^[a-z_][a-z0-9_-]*$ ]] || _fallar "VPS_USUARIO no es válido."
	[[ "$VPS_PUERTO" =~ ^[0-9]+$ ]] || _fallar "VPS_PUERTO tiene que ser un número."
	[[ "$VPS_RUTA" =~ ^/[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)+$ ]] || _fallar "VPS_RUTA tiene que ser absoluta, con al menos dos niveles (por ejemplo /var/www/signos)."
	[[ "$VPS_RUTA" != *..* ]] || _fallar "VPS_RUTA no puede llevar «..»."
}

_ssh() {
	local _opciones=(-p "$VPS_PUERTO" -o BatchMode=yes)
	[ -n "$VPS_LLAVE" ] && _opciones+=(-i "$VPS_LLAVE")
	ssh "${_opciones[@]}" "$VPS_USUARIO@$VPS_HOST" "$@"
}

_empaquetar() { tar -czf - "${_excluir[@]}" -C "$_origen" .; }

_simular() {
	echo "🔎 Simulación (no se toca el servidor). Para ejecutar: --aplicar"
	echo "   Origen:  $_origen"
	echo "   Destino: $VPS_USUARIO@$VPS_HOST:$VPS_RUTA (puerto $VPS_PUERTO)"
	echo "   1) Respaldo remoto: $VPS_RUTA -> $VPS_RUTA.respaldo-<fecha> (solo si el destino existe)"
	echo "   2) Copia con tar: se agregan o sobrescriben archivos; no se borra ninguno"
	echo "   Archivos a copiar: $(_empaquetar | tar -tzf - | grep -vc '/$')"
	_empaquetar | tar -tzf - | grep -v '/$' | head -n 15 | sed 's/^/     /' || true  # head corta la tubería: no es un error
}

_respaldar() {
	echo "💾 Respaldando $VPS_RUTA en el servidor..."
	# El «/.» copia el contenido: sin él, si la ruta es un enlace simbólico, el «respaldo» sería otro enlace a lo mismo.
	_ssh "if [ -d '$VPS_RUTA' ]; then cp -a '$VPS_RUTA/.' '$VPS_RUTA.respaldo-'\$(date +%Y%m%d%H%M%S); fi" < /dev/null
}

_copiar() {
	echo "📤 Copiando a $VPS_RUTA..."
	_ssh "mkdir -p '$VPS_RUTA'" < /dev/null
	# Sin esto, entrando como root los archivos quedarían del usuario de este equipo, y tar cambiaría dueño y permisos de la carpeta.
	_empaquetar | _ssh "tar --no-same-owner --no-overwrite-dir -xzf - -C '$VPS_RUTA'"
}

case "$*" in
	"") ;;
	--aplicar) _aplicar=1 ;;
	*) _fallar "Uso: $0 [--aplicar]" ;;
esac

_leer_config
_validar
if [ "$_aplicar" -eq 1 ]; then
	_respaldar
	_copiar
	echo "✅ Listo."
else
	_simular
fi
