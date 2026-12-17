#!/usr/bin/env bats
# Pruebas de lib/servicios (antes en tests/lib.bats).
load ../../helpers

setup() { setup_stubs; setup_system_stubs; }

run_lib() { run bash -c "source '$VPS_DIR/lib.sh'; $1"; }

@test "service_start_enable arranca y habilita" {
    run_lib 'service_start_enable nginx'
    grep -q "systemctl start nginx" "$SUDO_LOG"
    grep -q "systemctl enable nginx" "$SUDO_LOG"
}

@test "service_enable_restart habilita, limpia el contador de arranques (reset-failed) y reinicia, en ese orden" {
    run_lib 'service_enable_restart miapp'
    e=$(grep -n 'systemctl enable miapp' "$SUDO_LOG" | cut -d: -f1)
    r=$(grep -n 'systemctl reset-failed miapp' "$SUDO_LOG" | cut -d: -f1)
    s=$(grep -n 'systemctl restart miapp' "$SUDO_LOG" | cut -d: -f1)
    [ -n "$r" ]; [ "$e" -lt "$r" ]; [ "$r" -lt "$s" ]
}
