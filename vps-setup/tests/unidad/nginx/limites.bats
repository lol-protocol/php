#!/usr/bin/env bats
# Pruebas de nginx/limites (antes en tests/improvements.bats).
load ../../helpers

# Mejoras de robustez: argumentos obligatorios, un vhost por dominio, puertos de apps Python,
# 04 sin gastar intentos de Let's Encrypt, log de install-all.
setup() {
    setup_stubs; setup_system_stubs
    export NGINX_DIR="$BATS_TEST_TMPDIR/nginx" SYSTEMD_DIR="$BATS_TEST_TMPDIR/systemd"
    mkdir -p "$NGINX_DIR/sites-available" "$NGINX_DIR/sites-enabled" "$SYSTEMD_DIR"
}

# sudo que ejecuta de verdad lo que escribe en las rutas temporales y simula lo demas
sudo_tmp() { make_stub sudo 'echo "$*" >> "$SUDO_LOG"; case "$1" in -u|systemctl|nginx|chown|ufw|fail2ban-client) exit 0;; esac; for a in "$@"; do case "$a" in /var/*|/etc/*) exit 0;; esac; done; exec "$@"'; }

@test "06_B: limite de subida y timeouts en Nginx, y gunicorn con el mismo timeout" {
    export NOPORT=8001; sudo_tmp
    MAX_UPLOAD=50M PROXY_TIMEOUT=5m run bash "$VPS_DIR/06_B-setup-python-app.sh" blog blog.ejemplo.com 8001
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    v="$NGINX_DIR/sites-available/blog.ejemplo.com"
    grep -q 'client_max_body_size 50M;' "$v"
    grep -q 'proxy_read_timeout 5m;' "$v" && grep -q 'proxy_connect_timeout 10s;' "$v"
    grep -q -- '--timeout 300 --bind' "$SYSTEMD_DIR/blog.service"     # 5m = 300 s
}

@test "06_B: por omision limita las peticiones por IP (zona en conf.d y limit_req en el vhost)" {
    export NOPORT=8001; sudo_tmp
    run bash "$VPS_DIR/06_B-setup-python-app.sh" blog blog.ejemplo.com 8001
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    z="$NGINX_DIR/conf.d/limite-blog.conf"; v="$NGINX_DIR/sites-available/blog.ejemplo.com"
    grep -qx 'limit_req_zone $binary_remote_addr zone=app_blog:10m rate=10r/s;' "$z"
    grep -q 'limit_req zone=app_blog burst=20 nodelay;' "$v"
    grep -q 'limit_req_status 429;' "$v"
}

@test "06_B: RATE_LIMIT y RATE_BURST cambian el limite; RATE_LIMIT=0 lo quita (y borra la zona)" {
    export NOPORT=8001; sudo_tmp
    RATE_LIMIT=2r/s RATE_BURST=5 run bash "$VPS_DIR/06_B-setup-python-app.sh" blog blog.ejemplo.com 8001
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    z="$NGINX_DIR/conf.d/limite-blog.conf"; v="$NGINX_DIR/sites-available/blog.ejemplo.com"
    grep -q 'rate=2r/s;' "$z" && grep -q 'burst=5 nodelay;' "$v"
    RATE_LIMIT=0 run bash "$VPS_DIR/06_B-setup-python-app.sh" blog blog.ejemplo.com 8001
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    [ ! -e "$z" ]
    ! grep -q 'limit_req' "$v"
}

@test "06_B rechaza un RATE_LIMIT, RATE_BURST o APP_MEMORY_MAX invalidos sin tocar nada" {
    for env in 'RATE_LIMIT=10r/s;' 'RATE_BURST=x' 'APP_MEMORY_MAX=lots'; do
        : > "$SUDO_LOG"
        run env "$env" bash "$VPS_DIR/06_B-setup-python-app.sh" blog blog.ejemplo.com 8001
        [ "$status" -eq 2 ] || { echo "$env: status=$status"; return 1; }
        [ ! -s "$SUDO_LOG" ]
    done
}

@test "06_B pone un tope de memoria (MemoryMax) en el servicio: el 75 % de la RAM o APP_MEMORY_MAX" {
    export NOPORT=8001; sudo_tmp
    printf 'MemTotal:       %s kB\n' "$((2000 * 1024))" > "$BATS_TEST_TMPDIR/meminfo"; export MEMINFO_FILE="$BATS_TEST_TMPDIR/meminfo"
    run bash "$VPS_DIR/06_B-setup-python-app.sh" blog blog.ejemplo.com 8001
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    grep -qx 'MemoryMax=1500M' "$SYSTEMD_DIR/blog.service"
    APP_MEMORY_MAX=1G run bash "$VPS_DIR/06_B-setup-python-app.sh" blog blog.ejemplo.com 8001
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    grep -qx 'MemoryMax=1G' "$SYSTEMD_DIR/blog.service"
}

@test "06_D: limite de subida y timeouts tambien en el proxy a Tomcat" {
    sudo_tmp; make_stub systemctl 'exit 0'
    run bash "$VPS_DIR/06_D-setup-tomcat-app.sh" java.ejemplo.com
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    v="$NGINX_DIR/sites-available/java.ejemplo.com"
    grep -q 'client_max_body_size 20M;' "$v" && grep -q 'proxy_read_timeout 120s;' "$v"
}

@test "06_A: limite en Nginx y en PHP; el de PHP es global y solo SUBE (no achica el de otra app)" {
    sudo_tmp; export PHP_UPLOAD_INI="$BATS_TEST_TMPDIR/90-uploads.ini" WWW_DIR="$BATS_TEST_TMPDIR/www" PHP_POOL_DIR="$BATS_TEST_TMPDIR/pool.d"
    mkdir -p "$PHP_POOL_DIR"
    make_stub stat 'if [ "$1" = -c ] && [ "$2" = %U ]; then echo "${FAKE_OWNER:-root}"; else exec /usr/bin/stat "$@"; fi'
    export FAKE_OWNER=app-tienda
    run bash "$VPS_DIR/06_A-setup-php-app.sh" tienda tienda.ejemplo.com
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    grep -q 'client_max_body_size 20M;' "$NGINX_DIR/sites-available/tienda.ejemplo.com"
    grep -q 'fastcgi_pass unix:/run/php/app-tienda.sock;' "$NGINX_DIR/sites-available/tienda.ejemplo.com"
    grep -qx 'upload_max_filesize = 20M' "$PHP_UPLOAD_INI" && grep -qx 'post_max_size = 20M' "$PHP_UPLOAD_INI"
    grep -q "systemctl reload php8.3-fpm" "$SUDO_LOG"
    MAX_UPLOAD=1G run bash "$VPS_DIR/06_A-setup-php-app.sh" tienda tienda.ejemplo.com
    grep -qx 'upload_max_filesize = 1G' "$PHP_UPLOAD_INI"
    MAX_UPLOAD=5M run bash "$VPS_DIR/06_A-setup-php-app.sh" tienda tienda.ejemplo.com
    grep -qx 'upload_max_filesize = 1G' "$PHP_UPLOAD_INI"            # no se achica
    grep -q 'client_max_body_size 5M;' "$NGINX_DIR/sites-available/tienda.ejemplo.com"   # el del sitio si
}

@test "MAX_UPLOAD / PROXY_TIMEOUT invalidos se rechazan antes de tocar nada" {
    MAX_UPLOAD='20M; return 200' run bash "$VPS_DIR/06_A-setup-php-app.sh" tienda tienda.ejemplo.com
    [ "$status" -eq 2 ]
    PROXY_TIMEOUT='0' run bash "$VPS_DIR/06_B-setup-python-app.sh" blog blog.ejemplo.com 8001
    [ "$status" -eq 2 ]
    [ ! -s "$SUDO_LOG" ]
}
