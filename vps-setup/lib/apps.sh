# shellcheck shell=bash
# lib/apps.sh -- Aislamiento por app: usuario de sistema propio y carpeta 750.
# Se carga desde lib.sh (source): no se ejecuta solo.

# app_has_code <carpeta>: 0 si la carpeta ya tiene algo que NO sea el venv/ de los scripts, es decir,
# codigo (o archivos) de la persona. 06_A y 06_B lo usan para no pisar una app ya subida al
# re-correrlos (por ejemplo, para cambiar el puerto o el limite de subida).
app_has_code() {
    [ -d "$1" ] && [ -n "$(find "$1" -mindepth 1 -maxdepth 1 ! -name venv -print -quit 2>/dev/null)" ]
}

app_user_name() { echo "${APP_USER_PREFIX}$1"; }

# create_app_user <usuario> <carpeta>: usuario de sistema sin login ni home propio (su "home" es la
# carpeta de la app). Idempotente. Para entrar como el: sudo -u <usuario> bash (no -s: su shell es nologin).
create_app_user() {
    local user=$1 home=$2
    if id "$user" > /dev/null 2>&1; then return 0; fi
    sudo useradd --system --user-group --home-dir "$home" --no-create-home --shell /usr/sbin/nologin "$user"
}

# own_app_dir <carpeta> <usuario> [grupo]: la carpeta (y su contenido) pasa a ser del usuario de la app, modo 750.
# El grupo es el del usuario salvo que se indique otro (las apps PHP usan www-data: asi Nginx lee lo estatico).
# Solo cambia el dueno de TODO el arbol si la carpeta esta vacia o ya es del usuario: sobre una app con
# codigo de OTRO dueno no se toca nada (chown -R cambiaria permisos de todos sus archivos) y se explica
# como migrarla a mano.
own_app_dir() {
    local path=$1 user=$2 group=${3:-$2} cur
    cur=$(stat -c %U "$path" 2> /dev/null || echo "")
    if [ "$cur" = "$user" ]; then
        :
    elif app_has_code "$path"; then
        echo "ERROR: $path ya tiene codigo y es de '$cur', no de '$user'." >&2
        echo "Para aislarla, pasala a su usuario (revisa antes que nada la use mas): sudo chown -R $user:$group $path" >&2
        exit 1
    else
        sudo chown -R "$user:$group" "$path"
    fi
    sudo chmod 750 "$path"
}

# @deprecated desde PR 3 de vps-setup (aislamiento por app): 06_A ya no deja la app a www-data sino a su
# usuario (create_app_user + own_app_dir). Se conserva como referencia; no la usa ningun script.
# Setup app directories with correct ownership
setup_app_directories() {
    local app_path=$1
    local domain=$2

    sudo mkdir -p "$app_path"
    # chown -R solo en una carpeta nueva o sin codigo: sobre una app ya subida cambiaria el dueno y
    # los permisos de TODOS sus archivos (un .env con 600, un deploy con otro usuario...)
    if app_has_code "$app_path"; then
        sudo chown www-data:www-data "$app_path"
    else
        sudo chown -R www-data:www-data "$app_path"
    fi
    setup_nginx_domain_logs "$domain"
}
