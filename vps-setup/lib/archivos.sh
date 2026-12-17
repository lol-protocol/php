# shellcheck shell=bash
# lib/archivos.sh -- Edicion de archivos de configuracion y copia de sitios estaticos.
# Se carga desde lib.sh (source): no se ejecuta solo.

# set_conf_line <archivo> <clave> <valor>: deja UNA linea "clave=valor" en un archivo de configuracion:
# reemplaza la existente o, si no hay, la agrega al final. Idempotente. unset_conf_line la quita.
# La clave y el valor van tal cual (sin regex ni "/" "&" "|" en ellos: son claves simples de .conf).
set_conf_line() {
    local file=$1 key=$2 value=$3
    if sudo grep -q "^${key}=" "$file"; then
        sudo sed -i "s|^${key}=.*|${key}=${value}|" "$file"
    else
        printf '%s=%s\n' "$key" "$value" | sudo tee -a "$file" > /dev/null
    fi
}

unset_conf_line() { sudo sed -i "/^${2}=/d" "$1"; }

# set_fpm_option <archivo> <clave> <valor>: deja UNA linea "clave = valor" en un pool de PHP-FPM (formato ini con
# espacios alrededor del "="): reemplaza la primera que haya, esté o no comentada con ";", y si no hay, la agrega.
# Idempotente. (set_conf_line es para "clave=valor" sin espacios.)
set_fpm_option() {
    local file=$1 key=$2 value=$3 re
    re="^[;[:space:]]*${key//./\\.}[[:space:]]*=.*"
    if sudo grep -qE "$re" "$file"; then
        sudo sed -i "0,/$re/s//${key} = ${value}/" "$file"
    else
        printf '%s = %s\n' "$key" "$value" | sudo tee -a "$file" > /dev/null
    fi
}

# Deploy landing page or app files
deploy_files() {
    local source_dir=$1
    local dest_dir=$2

    if [ ! -d "$source_dir" ]; then
        echo "ERROR: Source directory does not exist: $source_dir"
        return 1
    fi

    # "/." (not "/*") copies the CONTENTS of source_dir, including dotfiles,
    # and never fails just because the glob matched nothing. The previous
    # "cp * || cp source_dir dest_dir" fallback nested the whole source_dir
    # INSIDE dest_dir on any failure (e.g. landing-page/index.html would land
    # at $dest_dir/landing-page/index.html instead of $dest_dir/index.html),
    # silently 404-ing Nginx without the script ever reporting an error.
    sudo cp -r "$source_dir"/. "$dest_dir"/
    sudo find "$dest_dir" -type f -exec chmod 644 {} \;
    sudo find "$dest_dir" -type d -exec chmod 755 {} \;
    # De root: Nginx (www-data) solo necesita LEER la landing (archivos 644, carpetas 755); si fuera de www-data, un
    # proceso comprometido que corra como ese usuario podria reescribir el sitio.
    sudo chown -R root:root "$dest_dir"
}
