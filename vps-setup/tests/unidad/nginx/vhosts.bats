#!/usr/bin/env bats
# Pruebas de nginx/vhosts (antes en tests/improvements.bats).
load ../../helpers

# Mejoras de robustez: argumentos obligatorios, un vhost por dominio, puertos de apps Python,
# 04 sin gastar intentos de Let's Encrypt, log de install-all.
setup() {
    setup_stubs; setup_system_stubs
    export NGINX_DIR="$BATS_TEST_TMPDIR/nginx" SYSTEMD_DIR="$BATS_TEST_TMPDIR/systemd"
    mkdir -p "$NGINX_DIR/sites-available" "$NGINX_DIR/sites-enabled" "$SYSTEMD_DIR"
}

@test "claim_nginx_vhost: re-correr el mismo sitio vale; otro tipo/app en el mismo dominio no" {
    source "$VPS_DIR/lib.sh"
    printf '# vps-setup: 06_A-php tienda\nserver { server_name ejemplo.com www.ejemplo.com; }\n' > "$NGINX_DIR/sites-available/ejemplo.com"
    ln -s "$NGINX_DIR/sites-available/ejemplo.com" "$NGINX_DIR/sites-enabled/ejemplo.com"
    run claim_nginx_vhost ejemplo.com "06_A-php tienda";  [ "$status" -eq 0 ]
    run claim_nginx_vhost ejemplo.com "06_A-php otra";    [ "$status" -eq 1 ]; [[ "$output" == *"06_A-php tienda"* ]]
    run claim_nginx_vhost ejemplo.com "03-landing";       [ "$status" -eq 1 ]
}

@test "claim_nginx_vhost: detecta otro sitio activo con el mismo server_name, sin falsos positivos por prefijo" {
    source "$VPS_DIR/lib.sh"
    printf 'server {\n    server_name ejemplo.com www.ejemplo.com;\n}\n' > "$NGINX_DIR/sites-available/viejo"
    ln -s "$NGINX_DIR/sites-available/viejo" "$NGINX_DIR/sites-enabled/viejo"
    run claim_nginx_vhost ejemplo.com "03-landing";      [ "$status" -eq 1 ]; [[ "$output" == *"viejo"* ]]
    run claim_nginx_vhost www.ejemplo.com "03-landing";  [ "$status" -eq 1 ]
    run claim_nginx_vhost ejemplo.com.ar "03-landing";   [ "$status" -eq 0 ]
    run claim_nginx_vhost sub.ejemplo.com "03-landing";  [ "$status" -eq 0 ]
    run claim_nginx_vhost ejemploXcom.ar "03-landing";   [ "$status" -eq 0 ]
}

@test "un archivo hecho a mano para el dominio no se pisa" {
    source "$VPS_DIR/lib.sh"
    echo 'server { listen 80; }' > "$NGINX_DIR/sites-available/ejemplo.com"
    run claim_nginx_vhost ejemplo.com "03-landing"
    [ "$status" -eq 1 ]; [[ "$output" == *"creado a mano"* ]]
}

@test "enable_nginx_site: si nginx -t falla, desactiva el sitio nuevo y no recarga" {
    source "$VPS_DIR/lib.sh"
    echo x > "$NGINX_DIR/sites-available/ejemplo.com"
    make_stub sudo 'echo "$*" >> "$SUDO_LOG"; [ "$1 $2" = "nginx -t" ] && exit 1; [ "$1" = systemctl ] && exit 0; exec "$@"'
    run enable_nginx_site ejemplo.com
    [ "$status" -eq 1 ]
    [ ! -L "$NGINX_DIR/sites-enabled/ejemplo.com" ]
    ! grep -q "systemctl reload nginx" "$SUDO_LOG"
}

@test "enable_nginx_site: con nginx -t OK deja el enlace y recarga" {
    source "$VPS_DIR/lib.sh"
    echo x > "$NGINX_DIR/sites-available/ejemplo.com"
    make_stub sudo 'echo "$*" >> "$SUDO_LOG"; case "$1" in nginx|systemctl) exit 0;; esac; exec "$@"'
    run enable_nginx_site ejemplo.com
    [ "$status" -eq 0 ]
    [ -L "$NGINX_DIR/sites-enabled/ejemplo.com" ]
    grep -q "systemctl reload nginx" "$SUDO_LOG"
}

@test "03/06_A/06_B/06_D usan enable_nginx_site y nombran el vhost por el dominio" {
    for s in 03-configure-nginx-site 06_A-setup-php-app 06_B-setup-python-app 06_D-setup-tomcat-app; do
        grep -q 'enable_nginx_site "\$DOMAIN"' "$VPS_DIR/$s.sh" || { echo "$s"; return 1; }
        grep -q 'sites-available/\$DOMAIN"' "$VPS_DIR/$s.sh" || { echo "$s"; return 1; }
        ! grep -q 'sites-available/\$APP_NAME' "$VPS_DIR/$s.sh"
    done
}

@test "03: el vhost estatico de la landing NO ejecuta PHP" {
    ! grep -q 'fastcgi_pass' "$VPS_DIR/03-configure-nginx-site.sh"
}

@test "landing-page: solo el SVG (sin titulo, subtitulo ni correo) y con descripcion accesible" {
    f="$VPS_DIR/../landing-page/index.html"
    ! grep -qiE '<h[1-6]|<p[ >]|mailto:|<a |<button' "$f"
    grep -q '<svg [^>]*role="img"[^>]*aria-label=' "$f"
    [ "$(grep -c '<polygon' "$f")" -eq 9 ]            # los 9 poligonos del dibujo original, intactos
    grep -q 'prefers-reduced-motion' "$f"
}
