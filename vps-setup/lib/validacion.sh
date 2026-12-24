# shellcheck shell=bash
# lib/validacion.sh -- Validacion de entradas con listas blancas, antes de tocar el sistema.
# Se carga desde lib.sh (source): no se ejecuta solo.

# Validacion de entradas. Dominio, email, nombres de app, etc. terminan dentro de
# archivos de Nginx/systemd/cron y de comandos con sudo; un valor con espacios,
# saltos de linea, ";" o "$(...)" romperia la configuracion o ejecutaria cosas.
# Se valida con listas BLANCAS (solo lo permitido), antes de tocar el sistema.
# Dominio en minusculas, sin punto final: etiquetas de 1-63 [a-z0-9-] (sin guion
# al inicio/fin), al menos un punto y TLD que empieza con letra. Punycode (xn--)
# vale; los nombres con caracteres Unicode deben pasarse ya convertidos.
validate_domain() {
    local d=$1
    [ "${#d}" -ge 4 ] && [ "${#d}" -le 253 ] || return 1
    [[ "$d" =~ ^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]([a-z0-9-]{0,61}[a-z0-9])$ ]]
}

validate_email() {
    local e=$1 local_part domain
    [ "${#e}" -le 254 ] || return 1
    [[ "$e" == *@* ]] || return 1
    local_part=${e%@*}
    domain=${e##*@}
    [[ "$local_part" =~ ^[A-Za-z0-9._%+-]{1,64}$ ]] || return 1
    validate_domain "${domain,,}"
}

validate_ipv4() {
    [[ "$1" =~ ^((25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9]?[0-9])\.){3}(25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9]?[0-9])$ ]]
}

# Numero de workers de gunicorn (entero positivo).
validate_workers() { [[ "$1" =~ ^[1-9][0-9]{0,2}$ ]]; }

# Subcarpeta de la app que Nginx sirve como raiz web (ej. public): componentes con letras, digitos, ".", "_" y "-",
# sin "..", sin "/" al inicio ni al final.
validate_docroot() {
    [[ "$1" =~ ^[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)*$ ]] && [[ "$1" != *..* ]]
}

# Rama de git: letras, digitos, ".", "_", "-" y "/"; no empieza con "-" ni "/", sin ".." ni "//" ni final "/".
validate_branch() {
    [[ "$1" =~ ^[A-Za-z0-9._][A-Za-z0-9._/-]{0,99}$ ]] && [[ "$1" != *..* && "$1" != *//* && "$1" != */ && "$1" != *.lock ]]
}

# URL de un repositorio git: https://host/ruta, git@host:ruta (scp) o ssh://git@host/ruta. Sin usuario:clave en la URL
# (quedaria guardada en .git/config), sin consultas ni espacios, y sin que empiece con "-" (se leeria como opcion).
# DEPLOY_ALLOW_LOCAL=1 (solo para pruebas) admite una ruta absoluta.
validate_repo_url() {
    local u=$1
    [ "${#u}" -le 300 ] && [[ "$u" != -* && "$u" != *..* ]] || return 1
    [[ "$u" =~ ^https://[A-Za-z0-9.-]+(:[0-9]+)?/[A-Za-z0-9._~/%+-]+$ ]] && return 0
    [[ "$u" =~ ^[A-Za-z0-9._-]+@[A-Za-z0-9.-]+:[A-Za-z0-9._~/-]+$ ]] && return 0
    [[ "$u" =~ ^ssh://[A-Za-z0-9._-]+@[A-Za-z0-9.-]+(:[0-9]+)?/[A-Za-z0-9._~/-]+$ ]] && return 0
    [ "${DEPLOY_ALLOW_LOCAL:-0}" = 1 ] && [[ "$u" =~ ^/[A-Za-z0-9._/-]+$ ]]
}

# Puerto TCP local para una app (fuera del rango privilegiado).
validate_port() {
    [[ "$1" =~ ^[0-9]{4,5}$ ]] && [ "$1" -ge 1024 ] && [ "$1" -le 65535 ]
}

# IPv6 (forma completa o abreviada con "::"); solo hex y ":".
validate_ipv6() {
    [[ "$1" =~ ^[0-9a-fA-F:]+$ ]] && [[ "$1" == *:*:* ]] && [ "${#1}" -le 39 ]
}

# Tamano para Nginx/PHP: numero + K, M o G (ej. 20M). Max. 4 cifras.
validate_size() {
    [[ "$1" =~ ^[1-9][0-9]{0,3}[KMG]$ ]]
}

# Ritmo de peticiones para limit_req de Nginx: numero + r/s o r/m (ej. 10r/s, 60r/m), o 0 para no limitar.
validate_rate() {
    [ "$1" = 0 ] || [[ "$1" =~ ^[1-9][0-9]{0,3}r/[sm]$ ]]
}

# Rafaga de limit_req: cuantas peticiones de mas se aceptan antes del 429 (0 a 9999).
validate_burst() {
    [[ "$1" =~ ^(0|[1-9][0-9]{0,3})$ ]]
}

# Memoria maxima de un servicio systemd (MemoryMax): numero + K, M o G, o infinity (sin limite).
validate_memory() {
    [ "$1" = infinity ] || [[ "$1" =~ ^[1-9][0-9]{0,5}[KMG]$ ]]
}

# Tiempo para Nginx: numero + s o m (ej. 120s, 5m).
validate_duration() {
    [[ "$1" =~ ^[1-9][0-9]{0,3}[sm]$ ]]
}

# Nombre de app cuyo usuario de sistema "app-<nombre>" cabe en los 32 caracteres que admite Linux.
validate_appuser() {
    [ $(( ${#1} + ${#APP_USER_PREFIX} )) -le 32 ]
}

# Nombre de app / servicio systemd: minusculas, digitos, "_" y "-".
validate_name() {
    [[ "$1" =~ ^[a-z0-9][a-z0-9_-]{0,62}$ ]]
}

# Ruta de contexto de Tomcat: puede ser vacia (raiz); sin "/" ni "..".
validate_context_path() {
    [[ "$1" =~ ^[A-Za-z0-9._-]*$ ]] && [[ "$1" != *..* ]] && [[ "$1" != "." ]]
}

# URL de webhook que se guarda en un archivo que el monitor "source"-a como shell:
# no puede contener comillas, "$", "`", "\", espacios ni saltos de linea.
validate_webhook_url() {
    [[ "$1" =~ ^https?://[A-Za-z0-9._~:/?#@\!\&,\;=%+-]+$ ]]
}

# require_valid <tipo> <valor> <etiqueta>: si no valida, explica y sale con 2.
require_valid() {
    local kind=$1 value=$2 label=$3 hint
    if "validate_$kind" "$value"; then
        return 0
    fi
    case "$kind" in
        domain)       hint="en minusculas, con al menos un punto, sin espacios ni caracteres especiales (ej. ejemplo.com)" ;;
        email)        hint="formato usuario@dominio.com" ;;
        ipv4)         hint="una IPv4 como 203.0.113.5" ;;
        ipv6)         hint="una IPv6 como 2001:db8::5" ;;
        port)         hint="un numero entre 1024 y 65535" ;;
        appuser)      hint="como maximo $((32 - ${#APP_USER_PREFIX})) caracteres (su usuario de sistema es ${APP_USER_PREFIX}<nombre>, y Linux admite 32)" ;;
        size)         hint="un numero seguido de K, M o G (ej. 20M)" ;;
        workers)      hint="un entero positivo (ej. 3)" ;;
        branch)       hint="una rama de git (ej. main, release/1.2): letras, digitos, '.', '_', '-' y '/'" ;;
        repo_url)     hint="https://host/dueno/repo.git, git@host:dueno/repo.git o ssh://git@host/dueno/repo.git (sin usuario:clave en la URL)" ;;
        docroot)      hint="una subcarpeta de la app como public o web/public (letras, digitos, '.', '_' y '-'; sin '..')" ;;
        duration)     hint="un numero seguido de s o m (ej. 120s)" ;;
        rate)         hint="un numero seguido de r/s o r/m (ej. 10r/s), o 0 para no limitar" ;;
        burst)        hint="un entero entre 0 y 9999 (ej. 20)" ;;
        memory)       hint="un numero seguido de K, M o G (ej. 1G), o infinity" ;;
        name)         hint="minusculas, digitos, '_' y '-' (max. 63), debe empezar con letra o digito" ;;
        context_path) hint="letras, digitos, '.', '_' y '-' (sin '/' ni '..'); vacio = raiz" ;;
        webhook_url)  hint="una URL http(s) sin comillas, espacios, '\$' ni '\`'" ;;
        *)            hint="" ;;
    esac
    printf 'ERROR: %s invalido: %q\n  Debe ser: %s\n' "$label" "${value:0:80}" "$hint" >&2
    exit 2
}
