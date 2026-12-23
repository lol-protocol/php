# shellcheck shell=bash
# De lib/apps.sh: necesita app_has_code y setup_nginx_domain_logs.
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
