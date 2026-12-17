#!/usr/bin/env bats
# Pruebas de ssl/certbot (antes en tests/improvements.bats).
load ../../helpers

# Mejoras de robustez: argumentos obligatorios, un vhost por dominio, puertos de apps Python,
# 04 sin gastar intentos de Let's Encrypt, log de install-all.
setup() {
    setup_stubs; setup_system_stubs
    export NGINX_DIR="$BATS_TEST_TMPDIR/nginx" SYSTEMD_DIR="$BATS_TEST_TMPDIR/systemd"
    mkdir -p "$NGINX_DIR/sites-available" "$NGINX_DIR/sites-enabled" "$SYSTEMD_DIR"
}

@test "04 sin terminal y con DNS que no apunta al VPS: aborta SIN llamar a certbot" {
    DIGIP=198.51.100.1 run bash "$VPS_DIR/04-setup-ssl.sh" ejemplo.com < /dev/null
    [ "$status" -eq 1 ]
    [[ "$output" == *"--force"* ]]
    ! grep -q certbot "$SUDO_LOG"
}

@test "04 --force sigue aunque el DNS no apunte; --staging pide certificado de prueba" {
    DIGIP=198.51.100.1 run bash "$VPS_DIR/04-setup-ssl.sh" ejemplo.com --force < /dev/null
    [ "$status" -eq 0 ]
    grep -q "certbot run --nginx --agree-tos" "$SUDO_LOG"
    : > "$SUDO_LOG"
    run bash "$VPS_DIR/04-setup-ssl.sh" ejemplo.com a@ejemplo.com --staging < /dev/null
    [ "$status" -eq 0 ]
    grep -q "certbot run --nginx --test-cert .*--email a@ejemplo.com" "$SUDO_LOG"
    run bash "$VPS_DIR/04-setup-ssl.sh" ejemplo.com --inventada < /dev/null
    [ "$status" -eq 2 ]
}

@test "04: simulacro de renovacion solo de ESTE certificado, y si falla no tumba el script" {
    run bash "$VPS_DIR/04-setup-ssl.sh" ejemplo.com < /dev/null
    [ "$status" -eq 0 ]
    grep -q "certbot renew --dry-run --cert-name ejemplo.com" "$SUDO_LOG"
    make_stub sudo 'echo "$*" >> "$SUDO_LOG"; [ "$1 $2" = "certbot renew" ] && exit 1; [ "$1 $2" = "ufw status" ] && echo "Status: active"; exit 0'
    run bash "$VPS_DIR/04-setup-ssl.sh" ejemplo.com < /dev/null
    [ "$status" -eq 0 ]
    [[ "$output" == *"El certificado YA esta instalado"* ]]
    grep -q "systemctl reload nginx" "$SUDO_LOG"
}
