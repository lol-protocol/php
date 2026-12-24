# shellcheck shell=bash
# lib/recursos.sh -- Memoria, disco y lo que se dimensiona con ellos.
# Se carga desde lib.sh (source): no se ejecuta solo.

# Memoria: un VPS chico (1-2 GB) se queda sin RAM con los workers "por CPU" de gunicorn, sobre todo
# con varias apps. mem_total_mb lee la RAM real; gunicorn_workers acota los workers por app.
mem_total_mb() { awk '/^MemTotal:/ {print int($2 / 1024)}' "${MEMINFO_FILE:-/proc/meminfo}" 2> /dev/null || echo 0; }

# disk_free_gb <ruta>: GB libres (enteros) en el disco de esa ruta; si la ruta aun no existe, mira la carpeta que la contiene.
disk_free_gb() {
    local p=$1
    while [ ! -e "$p" ] && [ "$p" != / ]; do p=$(dirname "$p"); done
    df -Pk "$p" 2> /dev/null | awk 'NR==2 {print int($4 / 1048576)}'
}

# gunicorn_workers: (2 x CPU + 1), pero no mas de RAM_MB/512 (minimo 2) por app. 1 GB -> 2, 2 GB -> 3 o 4,
# 4 GB -> 8. GUNICORN_WORKERS=<n> fija el numero a mano (entero positivo).
gunicorn_workers() {
    local by_cpu=$(($(nproc) * 2 + 1)) mem cap
    if [ -n "${GUNICORN_WORKERS:-}" ]; then echo "$GUNICORN_WORKERS"; return 0; fi
    mem=$(mem_total_mb); cap=$((mem / 512)); [ "$cap" -ge 2 ] || cap=2
    [ "$by_cpu" -le "$cap" ] && echo "$by_cpu" || echo "$cap"
}

# app_memory_max: MemoryMax de la unidad systemd de una app (06_B). APP_MEMORY_MAX si esta definido;
# si no, el 75 % de la RAM, para que una app que crece sin control (o a la que le mandan trabajo pesado)
# la mate el kernel dentro de su propio grupo en vez de dejar sin memoria a SSH, Nginx y las demas apps.
app_memory_max() {
    local mem
    if [ -n "${APP_MEMORY_MAX:-}" ]; then echo "$APP_MEMORY_MAX"; return 0; fi
    mem=$(mem_total_mb)
    if [ "${mem:-0}" -gt 0 ] 2> /dev/null; then echo "$((mem * 3 / 4))M"; else echo infinity; fi
}
