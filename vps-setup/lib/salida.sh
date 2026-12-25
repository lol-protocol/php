# shellcheck shell=bash
# lib/salida.sh -- Mensajes y comprobaciones de entrada comunes a todos los scripts.
# Se carga desde lib.sh (source): no se ejecuta solo.

# print_header <n> <nombre>: encabezado de cada paso de instalacion.
print_header() {
    local step_num=$1
    local step_name=$2
    echo "========================================"
    echo "[$step_num] $step_name"
    echo "========================================"
    echo ""
}

# print_box <linea>...: recuadro de 58 columnas con una fila por argumento (los banners de install-all). Con el
# texto en un campo de ancho fijo el borde derecho siempre queda alineado; antes cada banner lo armaba a mano.
print_box() {
    local line
    echo "╔════════════════════════════════════════════════════════════╗"
    for line in "$@"; do printf "║ %-58s ║\n" "$line"; done
    echo "╚════════════════════════════════════════════════════════════╝"
}

# require_arg <valor> <uso>: sin valor, muestra el uso y sale con 2. Los scripts NO usan
# un dominio por defecto: correr uno sin argumentos en el servidor equivocado configuraria
# (o pediria certificados para) un dominio que no es el tuyo.
require_arg() {
    if [ -z "$1" ]; then
        echo "Uso: $2" >&2
        exit 2
    fi
}

# usage_error <mensaje>: error de uso (argumento invalido): el mensaje va a stderr y sale con 2. Antes unos scripts lo
# escribian en stdout y otros en stderr.
usage_error() {
    echo "$*" >&2
    exit 2
}

# need_value <opcion> $#: dentro del "case" de opciones, exige que despues de <opcion> venga su valor.
need_value() {
    [ "$2" -ge 2 ] || usage_error "Falta el valor de $1"
}

# Check if a required command/package is installed
check_dependency() {
    local command=$1
    local install_guidance=$2

    if ! command -v "$command" &> /dev/null; then
        echo "ERROR: $command no esta instalado."
        echo "Corre primero: $install_guidance"
        exit 1
    fi
}
