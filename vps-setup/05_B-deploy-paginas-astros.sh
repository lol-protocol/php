#!/bin/bash
set -e

source "$(dirname "$0")/lib.sh"

DOMAIN=${1:-}
require_arg "$DOMAIN" "$0 <dominio>   (ej. $0 initech.fun)"
require_valid domain "$DOMAIN" "El dominio (argumento 1)"
# La carpeta de la landing del dominio (la misma de 03 y 05): cada pagina queda en una subcarpeta.
SITE_PATH="$WWW_DIR/landing-page/$DOMAIN"

print_header "05_B" "Paginas de astros y animaciones para $DOMAIN"

if [ ! -d "$SITE_PATH" ]; then
    echo "ERROR: no existe $SITE_PATH"
    echo "Crea el sitio primero: ./03-configure-nginx-site.sh $DOMAIN"
    exit 1
fi

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
STAGING="$(mktemp -d)"
trap 'rm -rf "$STAGING"' EXIT

# Solo lo que la pagina usa: lo que se copie aqui queda PUBLICO, asi que las pruebas, las herramientas,
# el port a PHP y los documentos no van. Si falta algo en el repo, cp falla antes de tocar el sitio.
preparar() {   # preparar <proyecto> <ruta>...
    local proyecto=$1; shift
    if [ ! -d "$REPO_DIR/$proyecto" ]; then
        echo "ERROR: no esta $REPO_DIR/$proyecto. Corre este script con remote-run.sh, que sube la carpeta."
        exit 1
    fi
    mkdir -p "$STAGING/$proyecto"
    (cd "$REPO_DIR/$proyecto" && cp -r --parents "$@" "$STAGING/$proyecto/")
}
preparar astros-3d index.html css js datos/generado   # todo lo generado lo usa la pagina
preparar efemerides index.html css js datos/generado/modelo.js datos/generado/adopcion.js   # vectores.json es de las pruebas
preparar web-animations index.html src data README.md docs/guides   # el pie de la galeria enlaza estos dos

for proyecto in astros-3d efemerides web-animations; do
    sudo mkdir -p "$SITE_PATH/$proyecto"
    deploy_files "$STAGING/$proyecto" "$SITE_PATH/$proyecto"
done

echo ""
echo "✓ Paginas publicadas (Nginx no necesita recargarse):"
echo "  https://$DOMAIN/astros-3d/"
echo "  https://$DOMAIN/efemerides/"
echo "  https://$DOMAIN/web-animations/"
