# shellcheck shell=bash
# lib/nginx.sh -- Nginx: vhosts, sitios activos, logs por dominio y las piezas que comparten los vhosts.
# Se carga desde lib.sh (source): no se ejecuta solo.

# claim_nginx_vhost <dominio> <marca>: cada vhost se llama como su DOMINIO y lleva en su
# primera linea "# vps-setup: <marca>" (script + app). Falla si el dominio ya tiene un vhost
# con OTRA marca (otro tipo de sitio u otra app) o si otro sitio activo ya declara ese
# server_name: dos vhosts con el mismo dominio hacen que Nginx ignore uno en silencio.
# Re-correr el mismo script para el mismo dominio y app si se permite (es idempotente).
claim_nginx_vhost() {
    local domain=$1 mark=$2 f other existing re
    f="$NGINX_DIR/sites-available/$domain"
    # Si 04 ya le puso HTTPS (certbot agrega los bloques 443), el script reescribe el vhost solo en HTTP:
    # enable_nginx_site vuelve a instalar el certificado despues (ver restore_ssl).
    VHOST_HAD_SSL=0
    if grep -qs '^[[:space:]]*ssl_certificate[[:space:]]' "$f"; then VHOST_HAD_SSL=1; fi
    if [ -f "$f" ] && ! grep -qxF "# vps-setup: $mark" "$f"; then
        existing=$(grep -m1 '^# vps-setup:' "$f" | sed 's/^# vps-setup: //')
        echo "ERROR: $domain ya tiene un sitio (${existing:-creado a mano}) en $f." >&2
        echo "Quitalo primero con: ./10_B-remove-domain.sh $domain" >&2
        exit 1
    fi
    re="^[[:space:]]*server_name([[:space:]]+[^[:space:];]+)*[[:space:]]+(www\.)?${domain//./\\.}([[:space:];]|$)"
    for other in "$NGINX_DIR"/sites-enabled/*; do
        [ -e "$other" ] || continue
        [ "$(basename "$other")" = "$domain" ] && continue
        if grep -qE "$re" "$other"; then
            echo "ERROR: el sitio activo $(basename "$other") ya responde a $domain (server_name)." >&2
            echo "Quitalo primero (./10_B-remove-domain.sh ... --app $(basename "$other")) o usa otro dominio." >&2
            exit 1
        fi
    done
}

# restore_ssl <dominio>: vuelve a instalar en el vhost el certificado que ya existe (sin pedir otro a Let's
# Encrypt) despues de reescribirlo. Si falla, el sitio sigue en HTTP y se dice como arreglarlo.
restore_ssl() {
    local domain=$1
    echo "El dominio ya tenia HTTPS: reinstalando su certificado en el vhost..."
    if ! sudo certbot install --nginx --cert-name "$domain" --redirect --non-interactive; then
        echo "AVISO: no se pudo reinstalar el certificado de $domain: el sitio quedo solo en HTTP." >&2
        echo "Arreglalo con: ./04-setup-ssl.sh $domain admin@$domain" >&2
    fi
}

# enable_nginx_site <nombre>: activa sites-available/<nombre>, valida con "nginx -t" y recarga.
# Si nginx rechaza la configuracion, DESACTIVA el sitio nuevo (el archivo queda en
# sites-available para revisarlo): un enlace roto en sites-enabled impediria que Nginx
# arranque en el proximo reinicio y tumbaria todos los dominios.
enable_nginx_site() {
    local name=$1 link
    link="$NGINX_DIR/sites-enabled/$name"
    sudo ln -sf "$NGINX_DIR/sites-available/$name" "$link"
    if ! sudo nginx -t; then
        sudo rm -f "$link"
        echo "ERROR: nginx rechazo la configuracion de $name; se desactivo ese sitio (revisa $NGINX_DIR/sites-available/$name)." >&2
        return 1
    fi
    sudo systemctl reload nginx
    if [ "${VHOST_HAD_SSL:-0}" = 1 ]; then restore_ssl "$name"; fi
    # fail2ban resuelve el glob de logs por dominio (/var/log/nginx/*/...) al arrancar: un
    # dominio nuevo no queda vigilado hasta que recarga.
    if systemctl is-active --quiet fail2ban 2>/dev/null; then
        sudo fail2ban-client reload > /dev/null 2>&1 || true
    fi
}

# Create Nginx domain log directories.
# Must stay root-owned: Nginx opens logs as root, so a www-data-writable log dir
# lets a compromised app symlink its way to root (CVE-2016-1247).
setup_nginx_domain_logs() {
    local domain=$1
    sudo mkdir -p /var/log/nginx/"$domain"
}

# Piezas compartidas de los vhosts (03, 06_A, 06_B, 06_D, 06_E): se insertan con $(...) como marcador
# de la plantilla del vhost (plantillas/nginx/). Un cambio (otro timeout, un header) se hace aqui una vez y vale para todos.
# nginx_server_head <dominio>: puerto 80 (IPv4 e IPv6), server_name con www y los logs del dominio.
nginx_server_head() {
    local d=$1
    render_template nginx/_cabecera.conf DOMINIO="$d"
}

# nginx_proxy_location <destino>: "location /" que manda todo a una app local (gunicorn, Tomcat).
nginx_proxy_location() {
    local target=$1
    render_template nginx/_proxy.conf DESTINO="$target" PROXY_TIMEOUT="$PROXY_TIMEOUT"
}

# nginx_deny_hidden: 404 para archivos y carpetas ocultas (.git, .env, .env.example, .htaccess, .svn...), que si no
# se descargarian tal cual desde la URL. Excepcion: /.well-known/ (la validacion de certbot la necesita).
nginx_deny_hidden() {
    render_template nginx/_ocultos.conf
}

# nginx_deny_app_internals: 404 para lo que una app PHP no debe servir si su raiz web es la carpeta de la app:
# dependencias (vendor/, node_modules/) y manifiestos. Sin esto, un .php de vendor/ se podria ejecutar desde la URL.
nginx_deny_app_internals() {
    render_template nginx/_internos.conf
}

# nginx_rate_limit <app>: con RATE_LIMIT distinto de 0, deja en conf.d/ la zona "app_<app>" de limit_req
# (va en el bloque http{}, por eso no puede ir en el vhost) y escribe las lineas que usan esa zona,
# para insertarlas en el server{} del vhost. Con RATE_LIMIT=0 quita la zona y no escribe nada.
nginx_rate_limit() {
    local app=$1 zone_file
    zone_file="$NGINX_DIR/conf.d/limite-$app.conf"
    if [ "$RATE_LIMIT" = 0 ]; then
        sudo rm -f "$zone_file"
        echo "    # sin limite de peticiones (RATE_LIMIT=0)"
        return 0
    fi
    sudo mkdir -p "$NGINX_DIR/conf.d"
    render_template nginx/limite-zona.conf APP_NAME="$app" RATE_LIMIT="$RATE_LIMIT" | sudo tee "$zone_file" > /dev/null
    render_template nginx/_limite.conf APP_NAME="$app" RATE_BURST="$RATE_BURST"
}
