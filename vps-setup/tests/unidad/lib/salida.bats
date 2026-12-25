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

@test "print_box dibuja un recuadro de 60 columnas con una fila por argumento" {
    export LC_ALL=C.UTF-8   # largo en caracteres, no en bytes
    run_lib 'print_box "uno" "dos"'
    [ "$status" -eq 0 ]
    [ "${#lines[@]}" -eq 4 ]
    for l in "${lines[@]}"; do [ "${#l}" -eq 62 ]; done
    [[ "${lines[1]}" == "║ uno "*" ║" ]]
    [[ "${lines[2]}" == "║ dos "*" ║" ]]
}

@test "usage_error escribe a stderr y sale con 2; need_value exige el valor de la opcion" {
    run bash -c "source '$VPS_DIR/lib.sh'; usage_error 'mal' 2>/dev/null"
    [ "$status" -eq 2 ]
    [ -z "$output" ]
    run_lib 'need_value --app 1'
    [ "$status" -eq 2 ]
    [[ "$output" == *"Falta el valor de --app"* ]]
    run_lib 'need_value --app 2; echo sigue'
    [ "$status" -eq 0 ]
    [ "$output" = sigue ]
}
