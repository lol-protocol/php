#!/usr/bin/env bash
# Publica efemerides/ y astros-3d/ en un VPS por SSH, junto a la landing: /efemerides/ y /astros-3d/.
# Uso:  ./despliegue/desplegar-vps.sh             solo simula: no toca el servidor
#       ./despliegue/desplegar-vps.sh --aplicar   respalda lo publicado y copia
# Nunca borra nada del servidor: el respaldo es una copia y la copia solo agrega o sobrescribe.
# Necesita bash, ssh y tar (Ubuntu, WSL o Git Bash). Los datos del servidor van en despliegue/.env.
set -euo pipefail

_aqui="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
_repo="$(cd "$_aqui/../.." && pwd)"
_aplicar=0

# Solo lo que las páginas cargan: lo que se sube queda público. Es la misma lista de vps-setup/05_B.
_publicar=(
	astros-3d/index.html astros-3d/css astros-3d/js astros-3d/datos/generado
	efemerides/index.html efemerides/css efemerides/js efemerides/datos/generado/modelo.js efemerides/datos/generado/adopcion.js
)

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

_empaquetar() { tar -czf - -C "$_repo" "${_publicar[@]}"; }

_simular() {
	echo "🔎 Simulación (no se toca el servidor). Para ejecutar: --aplicar"
	echo "   Destino: $VPS_USUARIO@$VPS_HOST:$VPS_RUTA (puerto $VPS_PUERTO)"
	echo "   1) Respaldo remoto de astros-3d/ y efemerides/ en $VPS_RUTA.respaldo-<fecha> (fuera del sitio)"
	echo "   2) Copia con tar: se agregan o sobrescriben archivos; no se borra ninguno"
	echo "   Archivos a copiar:"
	_empaquetar | tar -tzf - | grep -v '/$' | sed 's/^/     /'
}

_respaldar() {
	echo "💾 Respaldando lo publicado..."
	_ssh "set -e; destino='$VPS_RUTA'.respaldo-\$(date +%Y%m%d%H%M%S); for d in astros-3d efemerides; do if [ -d '$VPS_RUTA'/\$d ]; then mkdir -p \"\$destino\"; cp -a '$VPS_RUTA'/\$d \"\$destino\"/; fi; done" < /dev/null
}

_copiar() {
	echo "📤 Copiando a $VPS_RUTA..."
	_ssh "test -d '$VPS_RUTA'" < /dev/null || _fallar "No existe $VPS_RUTA en el servidor: crea antes el sitio con vps-setup/."
	# Nginx solo necesita leer: archivos 644 y carpetas 755, vengan como vengan de Windows.
	_empaquetar | _ssh "tar -xzf - --no-same-owner -C '$VPS_RUTA' && chmod -R u=rwX,go=rX '$VPS_RUTA'/astros-3d '$VPS_RUTA'/efemerides"
}

case "${1:-}" in
	"") ;;
	--aplicar) _aplicar=1 ;;
	*) _fallar "Uso: $0 [--aplicar]" ;;
esac
[ "$#" -le 1 ] || _fallar "Uso: $0 [--aplicar]"

_leer_config
_validar
if [ "$_aplicar" -eq 1 ]; then
	_respaldar
	_copiar
	echo "✅ Listo."
else
	_simular
fi
