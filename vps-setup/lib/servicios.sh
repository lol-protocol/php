# shellcheck shell=bash
# lib/servicios.sh -- Servicios systemd.
# Se carga desde lib.sh (source): no se ejecuta solo.

# service_enable_restart <servicio>: lo habilita al arranque y lo REINICIA (no solo "start"): si ya estaba
# activo, "start" no hace nada y seguiria con la configuracion vieja. Usalo cuando el script acaba de
# cambiar la configuracion del servicio (unidad systemd, jail.local, zona...).
service_enable_restart() {
    local service=$1
    sudo systemctl enable "$service"
    # Un reinicio hecho por un script cuenta para StartLimitBurst de la unidad (3 por minuto en las apps): re-correr
    # 06_B varias veces seguidas (cambiar puerto, workers...) la dejaba en "failed" y la app caida. reset-failed borra
    # ese contador; un bucle de caidas por la app misma sigue frenado por la unidad.
    sudo systemctl reset-failed "$service" 2> /dev/null || true
    sudo systemctl restart "$service"
}

service_start_enable() {
    local service=$1
    sudo systemctl start "$service"
    sudo systemctl enable "$service"
}
