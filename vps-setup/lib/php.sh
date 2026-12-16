# shellcheck shell=bash
# lib/php.sh -- PHP-FPM: limite de subida y pools (el de cada app y el "www" por defecto).
# Se carga desde lib.sh (source): no se ejecuta solo.

# raise_php_upload_limit <tamano>: sube upload_max_filesize y post_max_size de PHP-FPM a <tamano>.
# PHP tiene sus propios limites (2M y 8M por defecto): con solo subir el de Nginx, PHP seguiria
# descartando el archivo. Es un ajuste GLOBAL de PHP-FPM (vale para todos los pools, aunque cada app tenga el
# suyo); el limite de cada sitio lo pone su client_max_body_size en Nginx. Si ya habia uno mas grande (de
# otra app), se conserva. Archivo reemplazable con PHP_UPLOAD_INI (pruebas).
raise_php_upload_limit() {
    local size=$1 ini current
    ini=${PHP_UPLOAD_INI:-/etc/php/$PHP_VERSION/fpm/conf.d/90-vps-setup-uploads.ini}
    to_bytes() { local n=${1%?}; case "${1: -1}" in K) echo $((n*1024));; M) echo $((n*1024**2));; G) echo $((n*1024**3));; esac; }
    current=$(sed -n 's/^upload_max_filesize *= *//p' "$ini" 2>/dev/null || true)   # aun no existe: vacio
    if [ ! -d "$(dirname "$ini")" ]; then
        echo "AVISO: no existe $(dirname "$ini") (¿falta 02_B-install-php.sh?): no se ajusto el limite de subida de PHP."
    elif [ -z "$current" ] || [ "$(to_bytes "$size")" -gt "$(to_bytes "$current")" ]; then
        printf 'upload_max_filesize = %s\npost_max_size = %s\n' "$size" "$size" | sudo tee "$ini" > /dev/null
        sudo systemctl reload "$PHP_FPM_SERVICE"
    fi
}

slim_default_php_pool() {
    local conf
    conf="${PHP_POOL_DIR:-/etc/php/$PHP_VERSION/fpm/pool.d}/www.conf"
    if [ ! -f "$conf" ]; then
        echo "  (no hay $conf: no se ajusta el pool por defecto)"
        return 0
    fi
    set_fpm_option "$conf" pm ondemand
    set_fpm_option "$conf" pm.max_children "$PHP_WWW_MAX_CHILDREN"
    set_fpm_option "$conf" pm.process_idle_timeout 10s
}

setup_php_pool() {
    local user=$1 dir conf
    dir=${PHP_POOL_DIR:-/etc/php/$PHP_VERSION/fpm/pool.d}
    conf="$dir/$user.conf"
    if [ ! -d "$dir" ]; then
        echo "ERROR: no existe $dir (¿falta 02_B-install-php.sh?)." >&2
        exit 1
    fi
    sudo tee "$conf" > /dev/null <<EOFPOOL
; vps-setup: pool de la app $user (lo regenera 06_A o 06_E al re-correrlo; no lo edites a mano)
[$user]
user = $user
group = $user
listen = /run/php/$user.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660
pm = ondemand
pm.max_children = $PHP_MAX_CHILDREN
pm.process_idle_timeout = 10s
EOFPOOL
    if command -v "php-fpm$PHP_VERSION" > /dev/null 2>&1 && ! sudo "php-fpm$PHP_VERSION" -t > /dev/null 2>&1; then
        sudo rm -f "$conf"
        echo "ERROR: PHP-FPM rechazo el pool de $user; se quito $conf. Revisa: sudo php-fpm$PHP_VERSION -t" >&2
        exit 1
    fi
    sudo systemctl reload "$PHP_FPM_SERVICE"
}
