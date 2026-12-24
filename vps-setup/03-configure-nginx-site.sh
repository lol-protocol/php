#!/bin/bash
set -e

source "$(dirname "$0")/lib.sh"

DOMAIN=${1:-}
require_arg "$DOMAIN" "$0 <dominio>   (ej. $0 initech.fun)"
require_valid domain "$DOMAIN" "El dominio (argumento 1)"
# Subcarpeta POR DOMINIO -- sin el "/$DOMAIN" al final, dos dominios distintos
# (ej. conce.com e initech.fun) terminarian compartiendo la misma carpeta y
# sirviendo el mismo contenido, porque ambos usarian literalmente el mismo path.
APP_PATH="$WWW_DIR/landing-page/$DOMAIN"

print_header "03" "Configuracion de Nginx para $DOMAIN"

claim_nginx_vhost "$DOMAIN" "03-landing"

# Carpeta donde vivira el sitio y carpeta de logs propia para ese dominio
# (separar los logs por dominio hace mucho mas facil depurar cuando hay varios sitios)
sudo mkdir -p "$APP_PATH"
setup_nginx_domain_logs "$DOMAIN"

# Copiamos la landing page del repo (carpeta ../landing-page/) al destino real que servira Nginx
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
deploy_files "$SCRIPT_DIR/../landing-page" "$APP_PATH"

# El vhost sale de plantillas/nginx/sitio-landing.conf: render_template cambia solo los @@MARCADORES@@, y los
# "$uri" de Nginx (que se resuelven en cada peticion, no ahora) quedan tal cual.
render_template nginx/sitio-landing.conf CABECERA="$(nginx_server_head "$DOMAIN")" APP_PATH="$APP_PATH" OCULTOS="$(nginx_deny_hidden)" | sudo tee "$NGINX_DIR/sites-available/$DOMAIN" > /dev/null

# 'sites-available' guarda la config; el enlace en 'sites-enabled' es lo que
# realmente activa el sitio (Nginx solo lee lo que hay en sites-enabled)
sudo rm -f "$NGINX_DIR/sites-enabled/default"   # quita la pagina de bienvenida por defecto de Nginx
# Activa, valida con nginx -t (si falla, desactiva este sitio) y recarga
enable_nginx_site "$DOMAIN"

echo ""
echo "✓ Nginx configurado para $DOMAIN"
echo "  Prueba ahora: curl http://$DOMAIN"
