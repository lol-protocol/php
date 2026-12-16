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

# Piezas compartidas de los vhosts (03, 06_A, 06_B, 06_D, 06_E): se insertan con $(...) dentro del heredoc
# del vhost. Un cambio (otro timeout, un header) se hace aqui una vez y vale para todos.
# nginx_server_head <dominio>: puerto 80 (IPv4 e IPv6), server_name con www y los logs del dominio.
nginx_server_head() {
    local d=$1
    cat <<EOFHEAD
    listen 80;
    listen [::]:80;
    server_name $d www.$d;

    access_log /var/log/nginx/$d/access.log;
    error_log /var/log/nginx/$d/error.log;
EOFHEAD
}

# nginx_proxy_location <destino>: "location /" que manda todo a una app local (gunicorn, Tomcat).
nginx_proxy_location() {
    local target=$1
    cat <<EOFPROXY
    location / {
        proxy_pass $target;
        proxy_connect_timeout 10s;          # la app es local: si no acepta en 10 s, esta caida
        proxy_send_timeout $PROXY_TIMEOUT;
        proxy_read_timeout $PROXY_TIMEOUT;  # cuanto puede tardar la app en responder (PROXY_TIMEOUT)
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
    }
EOFPROXY
}

# nginx_deny_hidden: 404 para archivos y carpetas ocultas (.git, .env, .env.example, .htaccess, .svn...), que si no
# se descargarian tal cual desde la URL. Excepcion: /.well-known/ (la validacion de certbot la necesita).
# Comillas simples en el heredoc: los "$" son de Nginx, no de bash.
nginx_deny_hidden() {
    cat <<'EOFHIDDEN'
    # Archivos ocultos (.git, .env, .htaccess...): 404. Excepcion: /.well-known/ (certbot).
    location ~ /\.(?!well-known/) {
        return 404;
    }
EOFHIDDEN
}

# nginx_deny_app_internals: 404 para lo que una app PHP no debe servir si su raiz web es la carpeta de la app:
# dependencias (vendor/, node_modules/) y manifiestos. Sin esto, un .php de vendor/ se podria ejecutar desde la URL.
nginx_deny_app_internals() {
    cat <<'EOFINTERNALS'
    # Dependencias y manifiestos: no son parte del sitio.
    location ~* ^/(vendor|node_modules)/ {
        return 404;
    }
    location ~* ^/(composer\.(json|lock)|package(-lock)?\.json)$ {
        return 404;
    }
EOFINTERNALS
}
