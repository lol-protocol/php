#!/usr/bin/env bats
# Pruebas de nginx/seguridad-y-rendimiento (antes en tests/hardening.bats).
load ../../helpers

setup() {
    setup_stubs; setup_system_stubs; export SUDO_EXEC=1
}

@test "07_B escribe los 4 headers con 'always' y sin directivas obsoletas" {
    export HEADERS_CONF="$BATS_TEST_TMPDIR/security-headers.conf"
    export TOKENS_CONF="$BATS_TEST_TMPDIR/server-tokens.conf" DEFAULT_CONF="$BATS_TEST_TMPDIR/00-default.conf"
    export NGINX_DIR="$BATS_TEST_TMPDIR/nginx"
    run bash "$VPS_DIR/07_B-nginx-security-headers.sh"
    [ "$status" -eq 0 ]
    for h in Strict-Transport-Security X-Frame-Options X-Content-Type-Options Referrer-Policy; do
        grep -q "add_header $h .* always;" "$HEADERS_CONF"
    done
    ! grep -qi "x-xss-protection\|includeSubDomains\|preload" "$HEADERS_CONF"
    grep -q "nginx -t" "$SUDO_LOG"
    grep -q "systemctl reload nginx" "$SUDO_LOG"
}

@test "07_B oculta la version de Nginx y define un vhost por defecto que corta el trafico ajeno" {
    export HEADERS_CONF="$BATS_TEST_TMPDIR/h.conf" TOKENS_CONF="$BATS_TEST_TMPDIR/t.conf" DEFAULT_CONF="$BATS_TEST_TMPDIR/d.conf"
    export NGINX_DIR="$BATS_TEST_TMPDIR/nginx"
    run bash "$VPS_DIR/07_B-nginx-security-headers.sh"
    [ "$status" -eq 0 ]
    grep -q '^server_tokens off;' "$TOKENS_CONF"
    grep -q 'listen 80 default_server;' "$DEFAULT_CONF" && grep -q 'return 444;' "$DEFAULT_CONF"
    grep -q 'listen 443 ssl default_server;' "$DEFAULT_CONF" && grep -q 'ssl_reject_handshake on;' "$DEFAULT_CONF"
}

@test "07_B quita el sitio default de Ubuntu (duplicaria default_server) y deja sites-available" {
    export HEADERS_CONF="$BATS_TEST_TMPDIR/h.conf" TOKENS_CONF="$BATS_TEST_TMPDIR/t.conf" DEFAULT_CONF="$BATS_TEST_TMPDIR/d.conf"
    export NGINX_DIR="$BATS_TEST_TMPDIR/nginx"
    mkdir -p "$NGINX_DIR/sites-available" "$NGINX_DIR/sites-enabled"
    echo 'server { listen 80 default_server; }' > "$NGINX_DIR/sites-available/default"
    ln -s "$NGINX_DIR/sites-available/default" "$NGINX_DIR/sites-enabled/default"
    run bash "$VPS_DIR/07_B-nginx-security-headers.sh"
    [ "$status" -eq 0 ]
    [ ! -e "$NGINX_DIR/sites-enabled/default" ]; [ -f "$NGINX_DIR/sites-available/default" ]
}

@test "07_B: si nginx rechaza la configuracion, quita el vhost por defecto y falla" {
    export HEADERS_CONF="$BATS_TEST_TMPDIR/h.conf" TOKENS_CONF="$BATS_TEST_TMPDIR/t.conf" DEFAULT_CONF="$BATS_TEST_TMPDIR/d.conf"
    export NGINX_DIR="$BATS_TEST_TMPDIR/nginx"; mkdir -p "$NGINX_DIR/sites-enabled"
    make_stub sudo 'echo "$*" >> "$SUDO_LOG"; case "$1" in nginx) exit 1;; systemctl) exit 0;; esac; exec "$@"'
    run bash "$VPS_DIR/07_B-nginx-security-headers.sh"
    [ "$status" -eq 1 ]
    [[ "$output" == *"nginx rechazo la configuracion"* ]]
    [ ! -e "$DEFAULT_CONF" ]
    ! grep -q "reload nginx" "$SUDO_LOG"
}

@test "07_E escribe gzip ampliado + open_file_cache SIN repetir 'gzip on;' (duplicado = nginx -t falla)" {
    export PERF_CONF="$BATS_TEST_TMPDIR/performance.conf"
    run bash "$VPS_DIR/07_E-nginx-performance.sh"
    [ "$status" -eq 0 ]
    grep -q '^gzip_types .*application/json.*image/svg+xml' "$PERF_CONF"
    grep -q '^gzip_vary on;' "$PERF_CONF" && grep -q '^open_file_cache ' "$PERF_CONF"
    ! grep -q '^gzip on;' "$PERF_CONF"
}

@test "07_E si nginx -t falla, quita su archivo y sale con error" {
    export PERF_CONF="$BATS_TEST_TMPDIR/performance.conf"
    make_stub sudo 'echo "$*" >> "$SUDO_LOG"; [ "$1 $2" = "nginx -t" ] && exit 1; [ "$1" = rm ] && exec "$@"; [ "$1" = tee ] && exec "$@"; exit 0'
    run bash "$VPS_DIR/07_E-nginx-performance.sh"
    [ "$status" -eq 1 ]
    [ ! -e "$PERF_CONF" ]
}
