#!/usr/bin/env bats
# Pruebas de lib/apps (antes en tests/lib.bats).
load ../../helpers

setup() { setup_stubs; setup_system_stubs; }

run_lib() { run bash -c "source '$VPS_DIR/lib.sh'; $1"; }

@test "setup_app_directories (en desuso) da la app a www-data pero no los logs" {
    run_lib 'setup_app_directories /var/www/app ejemplo.com'
    grep -q "chown -R www-data:www-data /var/www/app" "$SUDO_LOG"
    ! grep -q "chown.*/var/log/nginx" "$SUDO_LOG"
}
