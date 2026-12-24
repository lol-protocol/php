#!/bin/bash
set -e

# Source shared functions
source "$(dirname "$0")/lib.sh"

print_header "02_J" "Instalacion de Webmin"

# Como se accede a Webmin (por defecto, SOLO por tunel SSH):
#   (nada)                 escucha solo en 127.0.0.1: no hay puerto 10000 abierto a internet ni regla de UFW.
#                          Entras con:  ssh -L 10000:localhost:10000 usuario@IP_DEL_VPS  y abres
#                          https://localhost:10000. Funciona con cualquier IP (fija o dinamica).
#   WEBMIN_ALLOW_FROM=IP   escucha en todas las interfaces, pero UFW solo deja pasar a esa IP/CIDR.
#                          Solo tiene sentido con una IP fija.
#   WEBMIN_PUBLIC=1        abierto a todo internet (login de root/sudo expuesto a fuerza bruta: NO recomendado).
# Se valida ANTES de descargar/instalar nada (antes se validaba al final, con Webmin ya instalado).
WEBMIN_ALLOW_FROM=${WEBMIN_ALLOW_FROM:-}
WEBMIN_PUBLIC=${WEBMIN_PUBLIC:-0}
WEBMIN_CONF=${WEBMIN_CONF:-/etc/webmin/miniserv.conf}
if [ -n "$WEBMIN_ALLOW_FROM" ] && ! [[ "$WEBMIN_ALLOW_FROM" =~ ^[0-9]{1,3}(\.[0-9]{1,3}){3}(/[0-9]{1,2})?$ ]]; then
    echo "ERROR: WEBMIN_ALLOW_FROM debe ser una IPv4 o CIDR (ej. 203.0.113.5 o 203.0.113.0/24)"
    exit 2
fi
if [ -n "$WEBMIN_ALLOW_FROM" ] && [ "$WEBMIN_PUBLIC" = 1 ]; then
    echo "ERROR: WEBMIN_ALLOW_FROM y WEBMIN_PUBLIC=1 se contradicen: elige uno."
    exit 2
fi

echo "Webmin es una GUI que edita los archivos de configuracion nativos"
echo "de Linux (Nginx, cron, usuarios, firewall, etc). No reemplaza ni"
echo "controla nada por su cuenta: si lo desinstalas, todo sigue"
echo "funcionando exactamente igual porque solo edito archivos estandar."
echo ""

echo "[1/3] Agregando el repositorio oficial de Webmin..."
# El instalador del repositorio se baja de un COMMIT fijo y se compara con su SHA-256 antes de
# correrlo como root. Antes se bajaba setup-repos.sh de la rama master, que a su vez baja
# webmin-setup-repo.sh de master: cualquier cambio ahi (o una cuenta comprometida) corria como
# root sin que nadie lo revisara. Para subir de version: revisa el script nuevo y cambia los dos
# valores (o pasalos por el entorno, WEBMIN_SETUP_COMMIT y WEBMIN_SETUP_SHA256).
WEBMIN_SETUP_COMMIT=${WEBMIN_SETUP_COMMIT:-6639768aa4113b02ba6b2fb63f68372e55a615c5}   # 17 abr 2026
WEBMIN_SETUP_SHA256=${WEBMIN_SETUP_SHA256:-c752127dcd345494432979eb13140f358243b95b249e9fb7744034393dbccab9}
if ! [[ "$WEBMIN_SETUP_COMMIT" =~ ^[0-9a-f]{40}$ ]] || ! [[ "$WEBMIN_SETUP_SHA256" =~ ^[0-9a-f]{64}$ ]]; then
    echo "ERROR: WEBMIN_SETUP_COMMIT debe ser un commit de 40 caracteres hex y WEBMIN_SETUP_SHA256 una suma de 64." >&2
    exit 2
fi
# -f: si la URL devuelve error HTTP (ej. 404), curl falla claramente en vez
#     de guardar la pagina de error como si fuera el script.
# -sS: sin barra de progreso, pero SI muestra el error si -f lo dispara.
# mktemp -d (0700, nombre aleatorio) en vez de una ruta fija en /tmp: una ruta fija
# permite a otro usuario local dejar ahi un archivo o symlink y que root lo ejecute.
TMP_DIR=$(mktemp -d)
trap 'rm -rf "$TMP_DIR"' EXIT
SETUP_SCRIPT="$TMP_DIR/webmin-setup-repo.sh"
curl -fsS -o "$SETUP_SCRIPT" "https://raw.githubusercontent.com/webmin/webmin/$WEBMIN_SETUP_COMMIT/webmin-setup-repo.sh"
if ! printf '%s  %s\n' "$WEBMIN_SETUP_SHA256" "$SETUP_SCRIPT" | sha256sum -c --status; then
    echo "ERROR: el instalador de Webmin no coincide con el SHA-256 fijado: no se ejecuta." >&2
    echo "Revisa https://github.com/webmin/webmin/blob/$WEBMIN_SETUP_COMMIT/webmin-setup-repo.sh antes de cambiar la suma." >&2
    exit 1
fi
# --force: el instalador PREGUNTA "Setup Webmin stable repository? (y/N)". Sin terminal
# toma la "N" (y no agrega nada); por ssh -t (remote-run.sh) se queda esperando una tecla.
# OJO: el instalador puede salir con 0 aunque falle (con la descarga de la llave bloqueada
# devolvio 0). Por eso se comprueba a continuacion que el paquete quedo disponible.
sudo sh "$SETUP_SCRIPT" --force < /dev/null
if ! apt-cache show webmin > /dev/null 2>&1; then
    echo "ERROR: el repositorio de Webmin no quedo configurado (el paquete 'webmin' no aparece en apt)." >&2
    echo "Revisa la salida de arriba (descarga de la llave en download.webmin.com, conexion)." >&2
    exit 1
fi

echo "[2/3] Instalando Webmin..."
sudo apt-get install -y --install-recommends webmin

# Webmin acepta el login de root/sudo del sistema: abierto a todo internet es un blanco de
# fuerza bruta (fail2ban solo vigila SSH). Por eso, por defecto, no se abre al exterior.
echo "[3/3] Configurando el acceso a Webmin..."
if [ -n "$WEBMIN_ALLOW_FROM" ] || [ "$WEBMIN_PUBLIC" = 1 ]; then
    # Escucha en todas las interfaces (sin "bind=").
    unset_conf_line "$WEBMIN_CONF" bind
    if [ -n "$WEBMIN_ALLOW_FROM" ]; then
        if sudo ufw status | grep -q "Status: active"; then
            sudo ufw allow from "$WEBMIN_ALLOW_FROM" to any port 10000 proto tcp
        else
            echo "AVISO: ufw no esta activo; la regla no se agrego (corre 01-system-update.sh)"
        fi
        WEBMIN_MODE=ip
    else
        ufw_allow "10000/tcp"
        WEBMIN_MODE=publico
    fi
else
    # Solo localhost: sin regla de UFW (el trafico de loopback no pasa por el firewall) y se
    # quita cualquier regla abierta que una instalacion anterior haya dejado.
    set_conf_line "$WEBMIN_CONF" bind 127.0.0.1
    if sudo ufw status | grep -q "Status: active" && sudo ufw status | grep -qE '^10000/tcp +ALLOW'; then
        sudo ufw delete allow 10000/tcp > /dev/null 2>&1 || true
        echo "  Se quito la regla antigua de UFW que abria el 10000 a todo internet."
    fi
    WEBMIN_MODE=tunel
fi
# miniserv.conf solo se relee al reiniciar
sudo systemctl restart webmin

# Si install-all.sh llamo a este script, hereda su CACHED_PUBLIC_IP (variable
# exportada) y no vuelve a consultar ifconfig.me; si este script corre solo,
# get_public_ip() lo consulta normalmente.
IP=$(get_public_ip)

echo ""
echo "✓ Webmin instalado"
sudo systemctl status webmin --no-pager | head -5
echo ""
echo "Usuario y contraseña: los mismos que por SSH (root o tu usuario sudo)."
case "$WEBMIN_MODE" in
    tunel)
        echo "Webmin escucha SOLO en 127.0.0.1 (no hay puerto 10000 abierto a internet). Para entrar,"
        echo "desde TU equipo abre un tunel SSH y deja esa terminal abierta:"
        echo "  ssh -L 10000:localhost:10000 usuario@$IP"
        echo "y en el navegador:  https://localhost:10000   (el certificado es autofirmado: acepta el aviso)"
        ;;
    ip)
        echo "Acceso directo, solo desde $WEBMIN_ALLOW_FROM:  https://$IP:10000"
        ;;
    publico)
        echo "  https://$IP:10000"
        echo ""
        echo "AVISO DE SEGURIDAD: el puerto 10000 esta abierto a todo internet. Cierralo y usa el tunel SSH:"
        echo "  sudo ufw delete allow 10000/tcp; ./02_J-install-webmin.sh   (sin WEBMIN_PUBLIC)"
        ;;
esac
echo ""
echo "Modulos utiles ya incluidos: Nginx Webserver, Usuarios y Grupos,"
echo "Tareas Cron, Firewall (UFW), Actualizacion de Paquetes, Gestor de Archivos."
echo ""
echo "Nada de esto es obligatorio para que el resto de los scripts funcione:"
echo "Webmin es 100% opcional y solo una capa visual sobre los mismos"
echo "comandos (nginx, certbot, systemctl, etc.) que ya usan estos scripts."
