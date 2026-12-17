#!/bin/bash
# Biblioteca compartida de los scripts de vps-setup. Cada script la carga al empezar:
#   source "$(dirname "$0")/lib.sh"
# Este archivo solo carga los modulos de lib/ (un tema por archivo). La lista es explicita y ordenada:
# config va primero porque los demas modulos usan sus variables.

_VPS_LIB_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/lib"

for _vps_modulo in config plantillas salida sistema recursos servicios archivos nginx php apps base_datos red validacion; do
    # shellcheck source=/dev/null  # la ruta se arma en tiempo de ejecucion; shellcheck revisa lib/*.sh por separado
    source "$_VPS_LIB_DIR/$_vps_modulo.sh"
done
unset _vps_modulo
