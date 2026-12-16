#!/usr/bin/env bats
# Pruebas de lib/apps-codigo (antes en tests/improvements.bats).
load ../../helpers

# Mejoras de robustez: argumentos obligatorios, un vhost por dominio, puertos de apps Python,
# 04 sin gastar intentos de Let's Encrypt, log de install-all.
setup() {
    setup_stubs; setup_system_stubs
    export NGINX_DIR="$BATS_TEST_TMPDIR/nginx" SYSTEMD_DIR="$BATS_TEST_TMPDIR/systemd"
    mkdir -p "$NGINX_DIR/sites-available" "$NGINX_DIR/sites-enabled" "$SYSTEMD_DIR"
}

@test "app_has_code: carpeta inexistente, vacia o solo con venv/ = sin codigo; con cualquier otro archivo = con codigo" {
    source "$VPS_DIR/lib.sh"
    ! app_has_code "$BATS_TEST_TMPDIR/no-existe"
    mkdir -p "$BATS_TEST_TMPDIR/a/venv/bin"; ! app_has_code "$BATS_TEST_TMPDIR/a"
    touch "$BATS_TEST_TMPDIR/a/.env"; app_has_code "$BATS_TEST_TMPDIR/a"
    mkdir -p "$BATS_TEST_TMPDIR/b/public"; app_has_code "$BATS_TEST_TMPDIR/b"      # layout tipo Laravel
}
