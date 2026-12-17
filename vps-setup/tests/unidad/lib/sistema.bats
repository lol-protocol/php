#!/usr/bin/env bats
# Pruebas de lib/sistema (antes en tests/lib.bats).
load ../../helpers

setup() { setup_stubs; setup_system_stubs; }

run_lib() { run bash -c "source '$VPS_DIR/lib.sh'; $1"; }

@test "ufw_allow no agrega la regla si UFW esta inactivo" {
    UFW_STATUS=inactive run_lib 'ufw_allow "10000/tcp"'
    [ "$status" -eq 0 ]
    [[ "$output" == *"not active"* ]]
    ! grep -q "ufw allow" "$SUDO_LOG"
}

@test "ufw_allow agrega la regla si UFW esta activo" {
    run_lib 'ufw_allow "10000/tcp"'
    [ "$status" -eq 0 ]
    grep -q "ufw allow 10000/tcp" "$SUDO_LOG"
}
