#!/bin/bash
# Ejecuta un script de vps-setup/ en el VPS desde TU equipo, por SSH (solo llave).
# Sube vps-setup/ y landing-page/ (con tar, sin necesitar rsync en el VPS) y corre
# el script con ssh -t, asi los prompts interactivos funcionan. Para Marcalibros (06_E, o 10_A con
# --type marcalibros) sube ademas el codigo de la app y de defamatory-content-review; para 05_B,
# astros-3d/, efemerides/ y web-animations/.
#
# Uso:  ./remote-run.sh [--dry-run] <script.sh> [argumentos...]
# Ej.:  ./remote-run.sh install-all.sh initech.fun admin@initech.fun --yes
#       ./remote-run.sh 08-healthcheck.sh initech.fun
# Config: vps.env junto a este script (ver config/vps.env.example), o VPS_ENV=/otra/ruta.
set -e
set -o pipefail   # que un fallo de tar (lado local) no pase inadvertido en "tar | ssh"

DRY_RUN=0
if [ "$1" = "--dry-run" ]; then DRY_RUN=1; shift; fi
if [ -z "$1" ]; then sed -n '2,10p' "$0"; exit 2; fi
SCRIPT=$1; shift

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ENV_FILE=${VPS_ENV:-$HERE/vps.env}
# shellcheck disable=SC1090
[ -f "$ENV_FILE" ] && source "$ENV_FILE"

VPS_USER=${VPS_USER:-ubuntu}
VPS_PORT=${VPS_PORT:-22}
REMOTE_DIR=${REMOTE_DIR:-vps-setup-run}
# Estos valores terminan en la linea de comandos de ssh y en el comando remoto. Un
# host que empiece con "-" se leeria como OPCION de ssh (ej. -oProxyCommand=...) y
# ejecutaria comandos locales; REMOTE_DIR y SCRIPT se interpolan sin comillas.
bad() { echo "ERROR: $1 invalido: $(printf '%q' "${2:0:60}")"; exit 2; }
[ -z "$VPS_HOST" ] || [[ "$VPS_HOST" =~ ^[A-Za-z0-9][A-Za-z0-9._:-]*$ ]] || bad VPS_HOST "$VPS_HOST"
[[ "$VPS_USER" =~ ^[a-z_][a-z0-9_-]*$ ]] || bad VPS_USER "$VPS_USER"
[[ "$VPS_PORT" =~ ^[0-9]{1,5}$ ]] || bad VPS_PORT "$VPS_PORT"
[[ "$REMOTE_DIR" =~ ^[A-Za-z0-9][A-Za-z0-9._-]*$ ]] || bad REMOTE_DIR "$REMOTE_DIR"
[[ "$SCRIPT" =~ ^[A-Za-z0-9][A-Za-z0-9._-]*\.sh$ ]] || bad "script" "$SCRIPT"
if [ -z "$VPS_HOST" ]; then
    echo "ERROR: falta VPS_HOST. Crea $ENV_FILE a partir de config/vps.env.example."
    exit 1
fi
if [ ! -f "$HERE/$SCRIPT" ]; then
    echo "ERROR: no existe $HERE/$SCRIPT"
    exit 1
fi

SSH_OPTS=(-p "$VPS_PORT" -o StrictHostKeyChecking=accept-new)
[ -n "$VPS_KEY" ] && SSH_OPTS+=(-i "${VPS_KEY/#\~/$HOME}")
TARGET="$VPS_USER@$VPS_HOST"

# Los argumentos se escapan para que sobrevivan al shell remoto (espacios, comillas).
printf -v REMOTE_ARGS ' %q' "$@"
REMOTE_CMD="cd $REMOTE_DIR/vps-setup && chmod +x ./*.sh && ./$SCRIPT$REMOTE_ARGS"

# Carpetas que se suben: 06_E copia la app desde el monorepo, asi que tiene que estar en el VPS.
SUBIR=(vps-setup landing-page)
EXCLUIR=(--exclude='vps-setup/vps.env' --exclude='vps-setup/tests')
if [[ "$SCRIPT" == 06_E-* ]] || { [[ "$SCRIPT" == 10_A-* ]] && [[ " $* " == *" marcalibros "* ]]; }; then
    SUBIR+=(marcalibros-plataforma-pos-brand-identity defamatory-content-review)
    EXCLUIR+=(--exclude='*/vendor' --exclude='*/node_modules' --exclude='*/.phpunit.cache' --exclude='*/catalog/png'
              --exclude='*/tests' --exclude='*/e2e' --exclude='defamatory-content-review/_Garbage' --exclude='*/.git')
fi
if [[ "$SCRIPT" == 05_B-* ]]; then
    SUBIR+=(astros-3d efemerides web-animations)
    EXCLUIR+=(--exclude='*/pruebas' --exclude='astros-3d/_Garbage' --exclude='efemerides/_Garbage' --exclude='*/node_modules'
              --exclude='web-animations/_Garbage' --exclude='web-animations/tests')
fi

if [ "$DRY_RUN" -eq 1 ]; then
    echo "[dry-run] tar -C <repo> -czf - ${SUBIR[*]} | ssh ${SSH_OPTS[*]} $TARGET 'mkdir -p $REMOTE_DIR && tar -xzf - -C $REMOTE_DIR'"
    echo "[dry-run] ssh -t ${SSH_OPTS[*]} $TARGET '$REMOTE_CMD'"
    exit 0
fi

echo "Subiendo scripts a $TARGET:~/$REMOTE_DIR ..."
tar -C "$HERE/.." "${EXCLUIR[@]}" -czf - "${SUBIR[@]}" \
    | ssh "${SSH_OPTS[@]}" "$TARGET" "mkdir -p $REMOTE_DIR && rm -rf ${SUBIR[*]/#/$REMOTE_DIR/} && tar -xzf - -C $REMOTE_DIR"

echo "Ejecutando $SCRIPT en el VPS ..."
ssh -t "${SSH_OPTS[@]}" "$TARGET" "$REMOTE_CMD"
