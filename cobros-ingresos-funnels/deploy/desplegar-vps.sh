#!/usr/bin/env bash
# Copia este proyecto a su carpeta en el VPS, con respaldo previo. Sin --aplicar SOLO SIMULA.
# Uso:    ./deploy/desplegar-vps.sh [--destino=RUTA] [--respaldos=RUTA] [--dueno=USUARIO] [--aplicar]
#   --destino    carpeta del proyecto en el VPS (por omisión /var/www/cobros; con --aplicar es obligatoria)
#   --respaldos  donde queda el .tar.gz de lo que había antes (por omisión /var/backups/cobros-despliegue)
#   --dueno      usuario de la app: lo copiado queda a su nombre (hace falta sudo). Sin esto queda a nombre de quien lo subió
#   --aplicar    ejecuta: respalda el destino y copia. Sin esto solo muestra qué haría
# Nunca borra nada del destino (no usa rsync --delete) ni toca .env, vendor/ ni datos/dinamicos/ (los respaldos).
# No corre composer ni migraciones: al terminar imprime los pasos que siguen (docs/DESPLIEGUE.md).
set -euo pipefail

# Muestra el encabezado de este archivo como ayuda.
_uso() { sed -n '2,9p' "$0"; }

# Imprime un error y sale.
_fallar() { echo "❌ $*" >&2; exit 1; }

# Exige que un programa exista, y dice cómo instalarlo en Ubuntu.
_exigir() { command -v "$1" >/dev/null 2>&1 || _fallar "Falta '$1': sudo apt install $2"; }

APLICAR=0
DESTINO=""
DUENO=""
RESPALDOS="/var/backups/cobros-despliegue"
for _arg in "$@"; do
	case "$_arg" in
		--aplicar) APLICAR=1 ;;
		--destino=*) DESTINO="${_arg#--destino=}" ;;
		--respaldos=*) RESPALDOS="${_arg#--respaldos=}" ;;
		--dueno=*) DUENO="${_arg#--dueno=}" ;;
		-h | --help) _uso; exit 0 ;;
		*) _fallar "Argumento desconocido: $_arg (usá --help)" ;;
	esac
done

ORIGEN="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
[ -f "$ORIGEN/public/index.php" ] || _fallar "No parece el proyecto de cobros: falta $ORIGEN/public/index.php"
if [ "$APLICAR" = 1 ] && [ -z "$DESTINO" ]; then
	_fallar "Con --aplicar hay que decir --destino=RUTA (no se adivina dónde copiar)"
fi
DESTINO="${DESTINO:-/var/www/cobros}"
_exigir rsync rsync
_exigir tar tar

# El usuario de la app tiene que existir, y solo root puede dejar archivos a nombre de otro.
CAMBIAR_DUENO=()
if [ -n "$DUENO" ]; then
	id -u -- "$DUENO" >/dev/null 2>&1 || _fallar "No existe el usuario '$DUENO' (--dueno)"
	CAMBIAR_DUENO=(--chown="$DUENO:$(id -gn -- "$DUENO")")
	if [ "$APLICAR" = 1 ] && [ "$(id -u)" != 0 ]; then _fallar "--dueno necesita sudo: solo root puede cambiar el dueño"; fi
elif [ "$APLICAR" = 1 ] && [ "$(id -u)" = 0 ]; then
	echo "⚠️  Sin --dueno=USUARIO lo copiado queda a nombre de quien lo subió, y la app puede quedar sin permiso" >&2
fi

# Carpetas que se pisan: con el destino dentro del origen el proyecto se copia dentro de si mismo, y con los respaldos
# dentro del destino (o del origen) el .tar.gz, que trae el .env, quedaria en la carpeta desplegada. realpath -m
# resuelve rutas relativas y enlaces aunque la carpeta no exista todavia.
_dentro() { case "$(realpath -m -- "$1")/" in "$(realpath -m -- "$2")/"*) return 0 ;; esac; return 1; }
_dentro "$DESTINO" "$ORIGEN" && _fallar "El destino ($DESTINO) esta dentro del proyecto que se copia ($ORIGEN)"
_dentro "$RESPALDOS" "$DESTINO" && _fallar "Los respaldos ($RESPALDOS) no pueden quedar dentro del destino ($DESTINO)"
_dentro "$RESPALDOS" "$ORIGEN" && _fallar "Los respaldos ($RESPALDOS) no pueden quedar dentro del proyecto que se copia ($ORIGEN)"

# Lo que nunca se copia: el .env y datos/dinamicos/ (los respaldos y todo lo que genera la app) son del servidor,
# y vendor/ se arma allí con composer.
EXCLUIR=(--exclude=.git --exclude=/vendor --exclude=/.env --exclude=/datos/dinamicos --exclude=.phpunit.result.cache)

if [ "$APLICAR" = 0 ]; then
	echo "🔎 SIMULACIÓN (no se escribe nada): $ORIGEN -> $DESTINO"
	# rsync dice «created directory» en la simulación aunque no cree nada: se quita para no confundir.
	rsync -a --dry-run --itemize-changes "${EXCLUIR[@]}" "$ORIGEN/" "$DESTINO/" | sed '/^created directory /d'
	echo "👉 Para ejecutar: $0 --destino=$DESTINO${DUENO:+ --dueno=$DUENO} --aplicar"
	exit 0
fi

# Respaldo de lo que hay en el destino, antes de copiar encima (sin vendor/, que se rehace, ni los respaldos de la
# base, que ya tienen su propia rotación). Trae el .env con la clave de la base: solo lo lee quien despliega (600).
if [ -d "$DESTINO" ] && [ -n "$(ls -A "$DESTINO")" ]; then
	(umask 077 && mkdir -p "$RESPALDOS")
	ARCHIVO="$RESPALDOS/cobros-$(date +%Y%m%d-%H%M%S).tar.gz"
	(umask 077 && tar -czf "$ARCHIVO" --exclude=./vendor --exclude=./datos/dinamicos/respaldos -C "$DESTINO" .)
	chmod 600 "$ARCHIVO"
	tar -tzf "$ARCHIVO" >/dev/null || _fallar "El respaldo $ARCHIVO no se puede leer: no copio nada"
	echo "💾 Respaldo: $ARCHIVO"
else
	echo "ℹ️  El destino está vacío o no existe: no hay nada que respaldar"
fi

mkdir -p "$DESTINO"
rsync -a --itemize-changes "${CAMBIAR_DUENO[@]}" "${EXCLUIR[@]}" "$ORIGEN/" "$DESTINO/"
echo "✅ Copiado a $DESTINO"
echo "Siguen (docs/DESPLIEGUE.md), en la carpeta del proyecto y como el usuario de la app:"
echo "  0. php -m | grep -E 'pdo_pgsql|mbstring|ctype'   # las tres extensiones tienen que salir"
echo "  1. composer install --no-dev --optimize-autoloader"
echo "  2. php bin/respaldar.php --carpeta=<carpeta de respaldos de la base>   # antes de migrar, si la base ya tiene datos"
echo "  3. php bin/migrar.php                                                  # en una base nueva, respaldar después"
echo "  4. php bin/estado.php"
