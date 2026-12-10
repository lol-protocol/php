#!/bin/bash
# Comprobacion PREVIA a install-all.sh: mira si este servidor esta en condiciones de recibir la instalacion y avisa de
# lo que la haria fallar a mitad de camino (o te dejaria fuera del VPS). Solo lee: no cambia nada del servidor.
# Uso: ./00-preflight.sh [dominio]   (sin dominio, omite la comprobacion del DNS)
#   Sale con codigo 1 si algo FALLA; los AVISOS y lo PENDIENTE (el DNS aun no apunta aqui) no cuentan.
# Rutas/valores reemplazables para pruebas: OS_RELEASE, MEMINFO_FILE, SSH_CONNECTION.
# Sin 'set -e' a proposito (igual que 08-healthcheck.sh): cada chequeo que falla se cuenta y el script sigue, para
# informar de todo en una sola corrida en vez de parar en el primer problema.

source "$(dirname "$0")/lib.sh"

case "${1:-}" in -h|--help) sed -n '2,6p' "$0"; exit 0 ;; esac
DOMAIN=${1:-""}
if [ "$#" -gt 1 ]; then echo "Uso: $0 [dominio]" >&2; exit 2; fi
[ -z "$DOMAIN" ] || require_valid domain "$DOMAIN" "El dominio (argumento 1)"
FAILS=0
WARNS=0

ok()   { echo "  [OK]    $1"; }
fail() { echo "  [FALLA] $1"; FAILS=$((FAILS + 1)); }
warn() { echo "  [AVISO] $1"; WARNS=$((WARNS + 1)); }
pend() { echo "  [PENDIENTE] $1"; }   # esperable antes de instalar: no es falla ni aviso

print_header "00" "Comprobacion previa${DOMAIN:+ ($DOMAIN)}"

echo "Sistema:"
OS_ID=$(os_id)
if os_supported; then
    ok "Ubuntu 24.04 LTS"
elif [ "${ALLOW_UNSUPPORTED_OS:-0}" = 1 ]; then
    warn "sistema no soportado ($OS_ID), pero ALLOW_UNSUPPORTED_OS=1: sigue bajo tu riesgo"
else
    fail "sistema no soportado ($OS_ID): estos scripts requieren Ubuntu 24.04 LTS (PHP 8.3, PostgreSQL 16); recrea el VPS con esa imagen"
fi

echo "Permisos:"
if [ "$(id -u)" -eq 0 ]; then
    ok "corres como root"
elif sudo -n true 2> /dev/null; then
    ok "sudo sin contraseña"
else
    warn "sudo te pedira la contraseña durante la instalacion (con una instalacion larga, conviene tener sudo sin contraseña o correr como root)"
fi

echo "Recursos:"
RAM_MB=$(mem_total_mb)
if [ "$RAM_MB" -le 0 ]; then
    warn "no se pudo leer la RAM"
elif [ "$RAM_MB" -lt 700 ]; then
    # (un VPS de "1 GB" suele reportar 900-990 MB por lo que reserva el kernel: eso entra en el aviso, no aqui)
    fail "${RAM_MB} MB de RAM: es muy poco incluso para Nginx + PHP + PostgreSQL (se recomiendan 2 GB; 1 GB alcanza sin Tomcat ni Whisper)"
elif [ "$RAM_MB" -lt 1800 ]; then
    warn "${RAM_MB} MB de RAM: alcanza para Nginx, PHP-FPM, PostgreSQL y pocas apps; no instales Tomcat ni Whisper aqui"
else
    ok "${RAM_MB} MB de RAM"
fi
FREE_GB=$(disk_free_gb /)
if [ -z "$FREE_GB" ]; then
    warn "no se pudo leer el espacio libre"
elif [ "$FREE_GB" -lt 5 ]; then
    fail "${FREE_GB} GB libres en el disco: la instalacion base (Java, PHP, PostgreSQL, Nginx) necesita al menos 5 GB"
elif [ "$FREE_GB" -lt 10 ]; then
    warn "${FREE_GB} GB libres: alcanza para la instalacion base, pero Whisper (02_I) pide 8 GB mas"
else
    ok "${FREE_GB} GB libres"
fi

# 01-system-update.sh hace "ufw limit OpenSSH", que SOLO abre el puerto 22, y despues activa el firewall: si tu SSH escucha en
# otro puerto, la siguiente conexion queda bloqueada y solo se vuelve a entrar por la consola de rescate del proveedor.
echo "SSH y firewall:"
SSH_PORT=${SSH_CONNECTION##* }
[[ "$SSH_PORT" =~ ^[0-9]+$ ]] || SSH_PORT=$(sshd -T 2> /dev/null | awk '/^port /{print $2; exit}')
if ! [[ "$SSH_PORT" =~ ^[0-9]+$ ]]; then
    warn "no se pudo saber en que puerto escucha tu SSH (corre esto conectado por ssh, o como root con sshd instalado)"
elif [ "$SSH_PORT" = 22 ]; then
    ok "SSH en el puerto 22 (el que abre 01 con ufw)"
elif sudo -n ufw show added 2> /dev/null | grep -qE "^ufw (limit|allow) $SSH_PORT(/tcp)?( |\$)" \
    || sudo -n ufw status 2> /dev/null | grep -qE "^$SSH_PORT(/tcp)?[[:space:]]+(ALLOW|LIMIT)"; then
    ok "SSH en el puerto $SSH_PORT y UFW ya lo permite"
else
    fail "tu SSH escucha en el puerto $SSH_PORT, pero 01-system-update.sh solo abre el 22 antes de activar UFW: te quedarias fuera. Antes: sudo ufw limit $SSH_PORT/tcp (con UFW aun inactivo basta: la regla queda guardada y este chequeo la reconoce)"
fi

echo "Puertos:"
for port in 80 443; do
    LISTEN=$(ss -ltnp "( sport = :$port )" 2> /dev/null | awk 'NR>1')
    if [ -n "$LISTEN" ]; then
        # Con permisos, ss dice QUE proceso escucha (users:(("nginx",...))); sin ellos, se infiere de si nginx esta activo.
        WHO=$(echo "$LISTEN" | grep -o 'users:(("[^"]*"' | head -1 | sed 's/users:(("//; s/"$//')
        if [ "$WHO" = nginx ] || { [ -z "$WHO" ] && command -v nginx > /dev/null 2>&1 && systemctl is-active --quiet nginx 2> /dev/null; }; then
            ok "el puerto $port lo usa nginx (instalacion previa)"
        else
            warn "ya hay ${WHO:-algo} escuchando en el puerto $port (¿apache2 u otro servidor web?): Nginx no podra arrancar; detenlo o quitalo antes"
        fi
    else
        ok "el puerto $port esta libre"
    fi
done

echo "Red:"
HAVE_CURL=1
if ! command -v curl > /dev/null 2>&1; then
    HAVE_CURL=0
    warn "curl no esta instalado todavia (lo instala 01-system-update.sh): la red y el DNS se comprueban despues, con 08-healthcheck.sh"
else
    # El espejo que apt usa DE VERDAD (muchos proveedores traen el suyo): ubuntu.sources o sources.list, y si apunta a una
    # lista de espejos ("mirror+file:/etc/apt/apt-mirrors.txt", como los runners de CI y algunos proveedores), el primero de
    # esa lista. Solo si NO se puede saber cual es se prueba archive.ubuntu.com, y entonces un fallo es un AVISO (tu proveedor
    # puede usar otro espejo): una FALLA solo cuando el espejo configurado es conocido y no responde.
    APT_SOURCES=${APT_SOURCES:-/etc/apt/sources.list.d/ubuntu.sources}
    APT_SOURCES_LIST=${APT_SOURCES_LIST:-/etc/apt/sources.list}
    MIRROR=""
    for f in "$APT_SOURCES" "$APT_SOURCES_LIST"; do
        [ -r "$f" ] || continue
        MIRROR=$(sed -n 's/^URIs:[[:space:]]*//p; s/^deb[[:space:]]\{1,\}\(\[[^]]*\][[:space:]]*\)\{0,1\}\([^[:space:]]*\).*/\2/p' "$f" 2> /dev/null | awk '{print $1; exit}')
        [ -z "$MIRROR" ] || break
    done
    case "$MIRROR" in mirror+file:*) MIRROR=$(awk '/^https?:\/\//{print $1; exit}' "${MIRROR#mirror+file:}" 2> /dev/null) ;; esac
    MIRROR_KNOWN=1
    if ! [[ "$MIRROR" =~ ^https?://[A-Za-z0-9.:/_-]+$ ]]; then MIRROR=http://archive.ubuntu.com/ubuntu/; MIRROR_KNOWN=0; fi
    CODE=$(curl -s -o /dev/null -m 8 -I -w '%{http_code}' "$MIRROR" 2> /dev/null)
    case "$CODE" in
        2*|3*) ok "los repositorios de Ubuntu responden ($MIRROR)" ;;
        *) if [ "$MIRROR_KNOWN" -eq 1 ]; then
               fail "no se alcanzan los repositorios de Ubuntu ($MIRROR): sin ellos apt no puede instalar nada"
           else
               warn "no pude saber que espejo usa apt y archive.ubuntu.com no responde: si tu proveedor usa otro espejo, ignora este aviso (prueba: sudo apt-get update)"
           fi ;;
    esac
    CODE=$(curl -s -o /dev/null -m 8 -w '%{http_code}' https://acme-v02.api.letsencrypt.org/directory 2> /dev/null)
    case "$CODE" in 2*) ok "Let's Encrypt responde" ;; *) warn "no se alcanza Let's Encrypt: no podras pedir el certificado (04); usa --skip-ssl si es solo temporal" ;; esac
fi

if [ -n "$DOMAIN" ] && [ "$HAVE_CURL" -eq 1 ]; then
    echo "DNS:"
    MY_IP=$(get_public_ip)
    if [ "$MY_IP" = "TU_IP_PUBLICA" ]; then
        warn "no se pudo saber la IP publica de este servidor: no se comprueba el DNS"
    elif ! command -v dig > /dev/null 2>&1; then
        warn "dig no esta instalado todavia (lo instala 01-system-update.sh): el DNS se comprueba despues, con 08-healthcheck.sh"
    elif verify_dns_resolution "$DOMAIN" "$MY_IP" > /dev/null; then
        ok "$DOMAIN y www.$DOMAIN apuntan a $MY_IP"
    else
        pend "$DOMAIN o www.$DOMAIN aun no apuntan a $MY_IP: instala con --skip-ssl y pide el certificado (04-setup-ssl.sh) cuando propague"
    fi
fi

echo ""
echo "Resultado: $FAILS falla(s), $WARNS aviso(s)"
if [ "$FAILS" -eq 0 ]; then
    echo "Todo listo para: ./install-all.sh ${DOMAIN:-<tu-dominio>} <tu@email.com> --dry-run   (y despues sin --dry-run)"
fi
[ "$FAILS" -eq 0 ]
