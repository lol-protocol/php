#!/usr/bin/env bats
# Pruebas de dominios/argumentos (antes en tests/improvements.bats).
load ../../helpers

# Mejoras de robustez: argumentos obligatorios, un vhost por dominio, puertos de apps Python,
# 04 sin gastar intentos de Let's Encrypt, log de install-all.
setup() {
    setup_stubs; setup_system_stubs
    export NGINX_DIR="$BATS_TEST_TMPDIR/nginx" SYSTEMD_DIR="$BATS_TEST_TMPDIR/systemd"
    mkdir -p "$NGINX_DIR/sites-available" "$NGINX_DIR/sites-enabled" "$SYSTEMD_DIR"
}

@test "los scripts que configuran un dominio exigen el argumento (no usan initech.fun por defecto)" {
    for s in 03-configure-nginx-site 04-setup-ssl 05-deploy-landing-page 05_B-deploy-paginas-astros 06_A-setup-php-app \
             06_B-setup-python-app 06_C-setup-dns-server 06_D-setup-tomcat-app install-all; do
        run bash "$VPS_DIR/$s.sh" < /dev/null
        [ "$status" -eq 2 ] || { echo "$s -> $status: $output"; return 1; }
        [[ "$output" == *"Uso:"* ]] || { echo "$s sin uso: $output"; return 1; }
    done
    ! grep -nE '\$\{[0-9]:-"[^"]*initech' "$VPS_DIR"/0*.sh "$VPS_DIR"/install-all.sh
    [ ! -s "$SUDO_LOG" ]
}

@test "10_A --port pasa el puerto a 06_B y solo vale para --type python" {
    run bash "$VPS_DIR/10_A-add-domain.sh" blog.ejemplo.com --type python --name blog --port 8002 --dry-run
    [ "$status" -eq 0 ]
    [[ "$output" == *"+ ./06_B-setup-python-app.sh blog blog.ejemplo.com 8002"* ]]
    run bash "$VPS_DIR/10_A-add-domain.sh" ejemplo.com --port 8002 --dry-run
    [ "$status" -eq 2 ]
    run bash "$VPS_DIR/10_A-add-domain.sh" blog.ejemplo.com --type python --port 99 --dry-run
    [ "$status" -eq 2 ]
}
