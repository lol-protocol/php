#!/usr/bin/env bats
# Pruebas de lib/salida (antes en tests/lib.bats).
load ../../helpers

setup() { setup_stubs; setup_system_stubs; }

run_lib() { run bash -c "source '$VPS_DIR/lib.sh'; $1"; }

@test "print_header imprime el paso y el nombre" {
    run_lib 'print_header 02_X "Algo"'
    [ "$status" -eq 0 ]
    [[ "$output" == *"[02_X] Algo"* ]]
}

@test "check_dependency pasa si el comando existe" {
    run_lib 'check_dependency bash "./nada.sh"'
    [ "$status" -eq 0 ]
}

@test "check_dependency falla y sugiere el script previo si falta" {
    run_lib 'check_dependency comando-inexistente-xyz "./02_A-install-java.sh"'
    [ "$status" -eq 1 ]
    [[ "$output" == *"no esta instalado"* ]]
    [[ "$output" == *"./02_A-install-java.sh"* ]]
}
