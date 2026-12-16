#!/usr/bin/env bats
# Pruebas de php/app-php (antes en tests/improvements.bats).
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

@test "PHP_VERSION de lib.sh manda en los paquetes de 02_B y en el servicio que revisa el healthcheck" {
    PHP_VERSION=8.4 run bash "$VPS_DIR/02_B-install-php.sh"
    grep -q "apt-get install -y php8.4 php8.4-fpm php8.4-cli" "$SUDO_LOG"
    ! grep -q "php8.3" "$SUDO_LOG"
    grep -q 'PHP_FPM_SERVICE' "$VPS_DIR/08-healthcheck.sh"
    ! grep -n 'php8\.3' "$VPS_DIR"/0[2-9]*.sh "$VPS_DIR"/09_A*.sh | grep -v ':[0-9]*:#'   # solo en comentarios
}

@test "06_A: la primera vez crea la pagina de prueba; al re-correr con tu codigo NO la reemplaza" {
    export WWW_DIR="$BATS_TEST_TMPDIR/www" PHP_UPLOAD_INI="$BATS_TEST_TMPDIR/90.ini" PHP_POOL_DIR="$BATS_TEST_TMPDIR/pool.d" APP_DB=0; sudo_tmp
    mkdir -p "$PHP_POOL_DIR"
    make_stub stat 'if [ "$1" = -c ] && [ "$2" = %U ]; then echo "${FAKE_OWNER:-root}"; else exec /usr/bin/stat "$@"; fi'
    export FAKE_OWNER=app-tienda
    run bash "$VPS_DIR/06_A-setup-php-app.sh" tienda tienda.ejemplo.com
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    grep -q "PHP-FPM + Nginx funcionando" "$WWW_DIR/tienda/index.php"
    echo '<?php echo "MI APP";' > "$WWW_DIR/tienda/index.php"
    echo 'SECRETO=1' > "$WWW_DIR/tienda/.env"
    MAX_UPLOAD=50M run bash "$VPS_DIR/06_A-setup-php-app.sh" tienda tienda.ejemplo.com
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    [[ "$output" == *"se conserva tu codigo"* ]]
    [ "$(cat "$WWW_DIR/tienda/index.php")" = '<?php echo "MI APP";' ]       # intacto
    [ "$(cat "$WWW_DIR/tienda/.env")" = 'SECRETO=1' ]
    grep -q 'client_max_body_size 50M;' "$NGINX_DIR/sites-available/tienda.ejemplo.com"   # y el cambio de config si se aplico
}

@test "06_A: sobre una app con codigo no hace chown -R (cambiaria dueno/permisos de todos sus archivos)" {
    export WWW_DIR="$BATS_TEST_TMPDIR/www" PHP_UPLOAD_INI="$BATS_TEST_TMPDIR/90.ini" PHP_POOL_DIR="$BATS_TEST_TMPDIR/pool.d"; sudo_tmp
    mkdir -p "$WWW_DIR/tienda" "$PHP_POOL_DIR"; echo x > "$WWW_DIR/tienda/index.php"
    make_stub stat 'if [ "$1" = -c ] && [ "$2" = %U ]; then echo "${FAKE_OWNER:-root}"; else exec /usr/bin/stat "$@"; fi'
    export FAKE_OWNER=app-tienda
    run bash "$VPS_DIR/06_A-setup-php-app.sh" tienda tienda.ejemplo.com
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    ! grep -q "chown -R .* $WWW_DIR/tienda" "$SUDO_LOG"
}
