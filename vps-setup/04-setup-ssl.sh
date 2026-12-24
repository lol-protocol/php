#!/bin/bash
set -e

# Source shared functions
source "$(dirname "$0")/lib.sh"

# Uso: ./04-setup-ssl.sh <dominio> [email] [--force] [--staging]
#   --force    sigue aunque el DNS aun no apunte a este VPS (sin preguntar)
#   --staging  certificado de PRUEBA de Let's Encrypt (no confiable en navegadores, pero
#              sin el limite semanal): util para probar el flujo sin gastar intentos reales
FORCE=0
STAGING=0
POSITIONAL=()
for arg in "$@"; do
    case "$arg" in
        --force) FORCE=1 ;;
        --staging) STAGING=1 ;;
        -*) echo "Opcion desconocida: $arg"; exit 2 ;;
        *) POSITIONAL+=("$arg") ;;
    esac
done
DOMAIN=${POSITIONAL[0]:-}
require_arg "$DOMAIN" "$0 <dominio> [email] [--force] [--staging]"
EMAIL=${POSITIONAL[1]:-"admin@$DOMAIN"}
require_valid domain "$DOMAIN" "El dominio (argumento 1)"
require_valid email "$EMAIL" "El email (argumento 2)"

print_header "04" "SSL/HTTPS con Let's Encrypt (Dominio: $DOMAIN)"

# Let's Encrypt verifica que el dominio realmente apunte a este servidor antes
# de emitir el certificado -- si el DNS no propago aun, Certbot fallara.
# Este chequeo previo evita gastar un intento (Let's Encrypt limita cuantas
# veces puedes pedir certificado para el mismo dominio por semana).
#
# Revisamos TANTO $DOMAIN como www.$DOMAIN porque el comando de Certbot de
# abajo pide el certificado para los dos a la vez (-d $DOMAIN -d www.$DOMAIN):
# si a cualquiera de los dos le falta el registro A, Certbot rechaza TODO el
# certificado (no emite uno parcial), no solo el subdominio que falla.
echo "Verificando que el DNS ya resuelve a este servidor..."
MY_IP=$(get_public_ip)
echo "IP de este VPS: $MY_IP"
echo ""

# Usar verify_dns_resolution (batched DNS lookup) en lugar de dos dig calls
if ! verify_dns_resolution "$DOMAIN" "$MY_IP"; then
    echo ""
    echo "ADVERTENCIA: el DNS de $DOMAIN y/o www.$DOMAIN todavia no apunta a este VPS."
    echo "Espera a que propague antes de continuar (puede tardar hasta 24-48h)."

    # Let's Encrypt limita los intentos fallidos por semana: sin DNS correcto, certbot
    # fallaria y gastaria uno. Sin terminal no hay a quien preguntar, asi que se aborta
    # salvo --force (antes se asumia que "ya propago" y se gastaba el intento).
    if [ "$FORCE" -eq 1 ]; then
        echo "--force: se continua sin esperar al DNS."
    elif [ -t 0 ]; then
        read -p "¿Continuar de todas formas? (s/n) " -n 1 -r
        echo
        if [[ ! $REPLY =~ ^[Ss]$ ]]; then
            exit 1
        fi
    else
        echo "Modo no interactivo: se aborta para no gastar un intento de Let's Encrypt."
        echo "Reintenta cuando el DNS propague, o usa --force (o --staging para probar)."
        exit 1
    fi
fi

# 'run' obtiene el certificado Y lo instala (agrega el bloque 443 y la
# redirección HTTP->HTTPS a la config de Nginx automaticamente). NOTA: el
# subcomando se llama 'run' (o 'certonly' si solo quisieras el certificado
# sin tocar Nginx) -- "certify" no existe en Certbot, es un error comun.
# --agree-tos / --no-eff-email / --non-interactive: evita que el comando se
#          detenga pidiendo confirmacion interactiva (necesario para automatizacion)
CERTBOT_EXTRA=()
[ "$STAGING" -eq 1 ] && CERTBOT_EXTRA+=(--test-cert)
sudo certbot run --nginx "${CERTBOT_EXTRA[@]}" \
    --agree-tos \
    --no-eff-email \
    --non-interactive \
    --email "$EMAIL" \
    -d "$DOMAIN" \
    -d "www.$DOMAIN"

# certbot.timer revisa automaticamente (2 veces al dia) si algun certificado
# esta por vencer y lo renueva solo -- los certificados de Let's Encrypt duran
# 90 dias, asi que sin esto habria que renovarlos a mano cada 3 meses
sudo systemctl enable certbot.timer
sudo systemctl start certbot.timer
# Simulacro de renovacion SOLO de este certificado (sin --cert-name revisaria todos los del
# servidor, y un problema de OTRO dominio haria fallar este script con el certificado nuevo ya
# instalado). Y no es fatal: si falla, se avisa, pero el certificado ya esta emitido y en uso.
if ! sudo certbot renew --dry-run --cert-name "$DOMAIN"; then
    echo "AVISO: el simulacro de renovacion de $DOMAIN fallo. El certificado YA esta instalado;"
    echo "revisa la renovacion con: sudo certbot renew --dry-run --cert-name $DOMAIN"
fi

sudo nginx -t
sudo systemctl reload nginx

echo ""
echo "✓ SSL configurado exitosamente"
# "|| true": esto es solo informativo -- si fallara, el certificado ya fue
# emitido e instalado arriba, no queremos que el script termine en error
# por un problema al solo LISTAR el resultado.
sudo certbot certificates -d "$DOMAIN" || true
echo ""
echo "Accede a: https://$DOMAIN"
