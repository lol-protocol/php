# shellcheck shell=bash
# lib/plantillas.sh -- Plantillas de configuracion (carpeta plantillas/): el texto de cada archivo que generan los
# scripts (vhosts de Nginx, unidades systemd, pools de PHP-FPM, sshd...) vive en un archivo propio, no dentro del
# codigo. Se carga desde lib.sh (source): no se ejecuta solo.

# render_template <plantilla> [NOMBRE=valor ...]: escribe la plantilla (ruta relativa a plantillas/) en la salida
# estandar, cambiando cada marcador @@NOMBRE@@ por su valor. Solo se cambian los marcadores que se pasan: un "$uri"
# o "$host" de Nginx queda tal cual (no son de bash). Si despues de sustituir queda algun @@MARCADOR@@, o el archivo
# no existe, falla (con codigo 1) sin escribir nada: nunca se genera una configuracion a medias.
# Uso tipico: render_template nginx/app-php.conf DOMINIO="$DOMAIN" | sudo tee "$destino" > /dev/null
render_template() {
    local file="$TEMPLATES_DIR/$1" content pair name
    shift
    if [ ! -f "$file" ]; then
        echo "ERROR: no existe la plantilla $file." >&2
        return 1
    fi
    IFS= read -r -d '' content < "$file" || true
    for pair in "$@"; do
        name=${pair%%=*}
        # Entre comillas: con bash 5.2 un "&" sin comillas en el reemplazo se leeria como "lo encontrado".
        content=${content//"@@${name}@@"/"${pair#*=}"}
    done
    if [[ $content =~ @@[A-Z_0-9]+@@ ]]; then
        echo "ERROR: la plantilla $1 tiene marcadores sin valor: ${BASH_REMATCH[0]}" >&2
        return 1
    fi
    printf '%s' "$content"
}
