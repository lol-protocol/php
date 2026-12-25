# shellcheck shell=bash
# lib/config.sh -- Valores por defecto de toda la biblioteca. Cada uno se puede reemplazar con una variable de entorno (los tests y las
# personas que ajustan una instalacion lo hacen asi).
# Se carga desde lib.sh (source): no se ejecuta solo.

# Carpeta de las plantillas de configuracion (ver lib/plantillas.sh). Esta junto a lib/ y lib.sh.
TEMPLATES_DIR=${TEMPLATES_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/plantillas}

# Raiz de los sitios web (cada app en <WWW_DIR>/<app>, cada landing en <WWW_DIR>/landing-page/<dominio>).
# Reemplazable en los tests. Es el UNICO lugar donde se fija (antes lo repetian 8 scripts, y 03 y 05 lo tenian fijo).
WWW_DIR=${WWW_DIR:-/var/www}

# Carpetas del sistema que los tests reemplazan (unico lugar donde se fijan sus valores por defecto).
SYSTEMD_DIR=${SYSTEMD_DIR:-/etc/systemd/system}
NGINX_LOG_DIR=${NGINX_LOG_DIR:-/var/log/nginx}
CRON_DIR=${CRON_DIR:-/etc/cron.d}

# Raiz de la configuracion de Nginx (reemplazable en los tests).
NGINX_DIR=${NGINX_DIR:-/etc/nginx}

# Version de PHP del stack: la que trae Ubuntu 24.04. Es el UNICO lugar donde se fija: los
# paquetes (02_B), el socket de PHP-FPM (06_A), el healthcheck (08) y la lista de servicios del
# monitor (la escribe 09_A en /etc/vps-monitor.conf) salen de aqui.
# shellcheck disable=SC2034  # variables para los scripts que hacen "source lib.sh"
PHP_VERSION=${PHP_VERSION:-8.3}

# shellcheck disable=SC2034
PHP_FPM_SERVICE="php${PHP_VERSION}-fpm"

# Tamano maximo de una peticion (subidas de archivos) en las apps (06_A/06_B/06_D). Sin esto
# Nginx usa 1 MB y rechaza cualquier subida mayor con un "413 Request Entity Too Large".
MAX_UPLOAD=${MAX_UPLOAD:-20M}

# Cuanto espera Nginx a una app (Python/Tomcat) antes de cortar con 504; el default (60 s) no se
# eligio para nada en particular. Formato Nginx: 120s, 5m...
PROXY_TIMEOUT=${PROXY_TIMEOUT:-120s}

# Limite de peticiones por IP en las apps Python (06_B), con limit_req de Nginx: sin esto, unas pocas
# peticiones pesadas seguidas ocupan todos los workers de gunicorn. RATE_LIMIT=0 lo quita.
# Lo que pasa de RATE_LIMIT y de la rafaga (RATE_BURST) recibe un 429.
RATE_LIMIT=${RATE_LIMIT:-10r/s}
RATE_BURST=${RATE_BURST:-20}

# Aislamiento por app: cada app tiene su usuario de sistema "app-<nombre>", sus archivos son
# suyos (750) y, si hay PostgreSQL, su propia base y su propio usuario de BD. Asi una app
# comprometida no lee el codigo, el .env ni la base de las demas.
APP_USER_PREFIX=${APP_USER_PREFIX:-app-}

# Llaves de despliegue (10_C): una carpeta por app, del usuario de la app y modo 700.
DEPLOY_KEYS_DIR=${DEPLOY_KEYS_DIR:-/var/lib/vps-setup/deploy-keys}

# Pool "www" de PHP-FPM (ver slim_default_php_pool en lib/php.sh): el pool "www" que trae Ubuntu corre como www-data y lo comparten todas las apps que
# no tengan pool propio. Con apps en pools propios queda sin uso, pero PHP-FPM necesita al menos un pool para
# arrancar, asi que no se quita: se pasa a "ondemand" con pocos procesos (sin trafico = sin procesos, menos RAM).
# PHP_WWW_MAX_CHILDREN (2 por defecto) acota cuantos puede abrir.
PHP_WWW_MAX_CHILDREN=${PHP_WWW_MAX_CHILDREN:-2}

# Pool PHP-FPM propio de cada app (ver setup_php_pool en lib/php.sh). Sus procesos corren como <usuario> (no como
# www-data), con su propio socket /run/php/<usuario>.sock, que solo Nginx (www-data) puede abrir. Asi una app
# PHP comprometida no lee las demas. "ondemand": sin procesos mientras nadie visita (poca RAM);
# PHP_MAX_CHILDREN (5 por defecto) acota cuantos puede abrir a la vez. Si la configuracion no valida, se quita
# el pool y se aborta sin tocar el resto de pools.
PHP_MAX_CHILDREN=${PHP_MAX_CHILDREN:-5}
