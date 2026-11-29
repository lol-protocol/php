#!/bin/bash
# Verificacion post-instalacion. Solo lee el estado: no cambia nada del servidor.
# Uso: ./08-healthcheck.sh [dominio] [--sin-ssl]   (sin dominio, omite las pruebas web)
#   --sin-ssl  el dominio aun no tiene certificado (install-all --skip-ssl): se prueba HTTP y se omiten
#              HTTPS, redireccion, certificado y headers (los headers de seguridad van sobre HTTPS).
#              Sin la opcion, se activa solo si el vhost del dominio no tiene HTTPS configurado.
# Sale con codigo 1 si algo FALLA; los AVISOS (cosas opcionales) y lo PENDIENTE (falta el certificado, o el DNS
# aun no apunta aqui) no cuentan.
# Sin 'set -e' a proposito: cada chequeo que falla se cuenta (FAILS) y el script sigue, para informar de todo
# en una sola corrida en vez de parar en el primer problema.

source "$(dirname "$0")/lib.sh"

DOMAIN=${1:-""}
NO_SSL=0
if [ "${2:-}" = "--sin-ssl" ]; then NO_SSL=1; elif [ -n "${2:-}" ]; then echo "Opcion desconocida: $2 (uso: $0 [dominio] [--sin-ssl])" >&2; exit 2; fi
[ -n "$DOMAIN" ] && require_valid domain "$DOMAIN" "El dominio (argumento 1)"
# Sin --sin-ssl: si el vhost del dominio existe pero no tiene HTTPS (no se pidio el certificado), lo tratamos
# igual: HTTPS, certificado y headers no pueden "fallar" por algo que aun no se hizo.
if [ "$NO_SSL" -eq 0 ] && [ -n "$DOMAIN" ] && [ -f "$NGINX_DIR/sites-enabled/$DOMAIN" ] \
    && ! grep -qE 'ssl_certificate|listen[[:space:]]+(\[::\]:)?443' "$NGINX_DIR/sites-enabled/$DOMAIN"; then
    NO_SSL=1
fi
FAILS=0
WARNS=0

ok()   { echo "  [OK]    $1"; }
fail() { echo "  [FALLA] $1"; FAILS=$((FAILS + 1)); }
warn() { echo "  [AVISO] $1"; WARNS=$((WARNS + 1)); }
pend() { echo "  [PENDIENTE] $1"; }   # esperable sin certificado: no es falla ni aviso

print_header "08" "Healthcheck${DOMAIN:+ de $DOMAIN}"

echo "Servicios:"
# Obligatorios: los instalan los pasos 02_B/02_D/02_E del flujo estandar.
for svc in nginx "$PHP_FPM_SERVICE" postgresql; do
    if systemctl is-active --quiet "$svc"; then ok "$svc activo"; else fail "$svc NO esta activo"; fi
done
# Opcionales: solo se revisan si estan instalados.
for svc in webmin fail2ban mariadb tomcat10; do
    if systemctl list-unit-files "$svc.service" 2>/dev/null | grep -q "$svc.service"; then
        if systemctl is-active --quiet "$svc"; then ok "$svc activo"; else fail "$svc instalado pero NO activo"; fi
    fi
done

# Webmin acepta el login de root/sudo: expuesto a internet es un blanco de fuerza bruta. Solo se
# avisa (no es una falla): hay quien lo abre a proposito para una IP fija con WEBMIN_ALLOW_FROM.
if systemctl is-active --quiet webmin 2>/dev/null; then
    if ss -ltn "( sport = :10000 )" 2>/dev/null | awk 'NR>1{print $4}' | grep -qvE '^(127\.0\.0\.1|\[::1\]):'; then
        warn "Webmin escucha en una direccion publica (puerto 10000): usa el tunel SSH (ver 02_J) o limitalo con WEBMIN_ALLOW_FROM"
    else
        ok "Webmin solo escucha en localhost (acceso por tunel SSH)"
    fi
fi

echo "Firewall:"
if sudo ufw status | grep -q "^Status: active"; then ok "UFW activo"; else fail "UFW inactivo"; fi

echo "Puertos escuchando:"
for port in 22 80 443; do
    if ss -ltn "( sport = :$port )" | grep -q LISTEN; then ok "puerto $port"
    elif [ "$port" = 443 ] && [ "$NO_SSL" -eq 1 ]; then pend "puerto 443: aun sin certificado (04-setup-ssl.sh)"
    else fail "nada escucha en el puerto $port"; fi
done

if [ -z "$DOMAIN" ]; then
    warn "sin dominio: se omiten DNS, HTTPS, certificado y headers (uso: $0 tudominio.com)"
else
    echo "DNS:"
    MY_IP=$(get_public_ip)
    DNS_OK=1
    if verify_dns_resolution "$DOMAIN" "$MY_IP" >/dev/null; then
        ok "$DOMAIN y www.$DOMAIN apuntan a $MY_IP"
    elif [ "$NO_SSL" -eq 1 ]; then
        DNS_OK=0
        pend "DNS de $DOMAIN o www.$DOMAIN aun no apunta a $MY_IP (sin DNS no se puede pedir el certificado; puede estar propagando)"
    else
        fail "DNS de $DOMAIN o www.$DOMAIN no apunta a $MY_IP (puede estar propagando)"
    fi

    if [ "$NO_SSL" -eq 1 ]; then
        echo "HTTP:"
        # Con el DNS aun sin apuntar aqui, se prueba este Nginx directamente (no el servidor al que apunte hoy).
        RESOLVE=(); [ "$DNS_OK" -eq 1 ] || RESOLVE=(--resolve "$DOMAIN:80:127.0.0.1")
        CODE=$(curl -s -o /dev/null -m 10 -w '%{http_code}' "${RESOLVE[@]}" "http://$DOMAIN/" || true)
        if [ "$CODE" = "200" ]; then ok "http://$DOMAIN responde 200${RESOLVE:+ (probado en este servidor)}"; else fail "http://$DOMAIN responde '${CODE:-sin respuesta}'"; fi
        pend "HTTPS, certificado y headers: aun sin SSL; cuando el DNS apunte aqui corre ./04-setup-ssl.sh $DOMAIN"
    else
    echo "HTTPS:"
    CODE=$(curl -s -o /dev/null -m 10 -w '%{http_code}' "https://$DOMAIN/" || true)
    if [ "$CODE" = "200" ]; then ok "https://$DOMAIN responde 200"; else fail "https://$DOMAIN responde '${CODE:-sin respuesta}'"; fi
    REDIR=$(curl -s -o /dev/null -m 10 -w '%{http_code}' "http://$DOMAIN/" || true)
    case "$REDIR" in
        301|302|308) ok "http://$DOMAIN redirige a HTTPS ($REDIR)";;
        *) fail "http://$DOMAIN no redirige a HTTPS (respuesta '${REDIR:-ninguna}')";;
    esac

    echo "Certificado:"
    END=$(echo | openssl s_client -servername "$DOMAIN" -connect "$DOMAIN:443" 2>/dev/null | openssl x509 -noout -enddate 2>/dev/null | cut -d= -f2)
    if [ -z "$END" ]; then
        fail "no se pudo leer el certificado de $DOMAIN"
    else
        DAYS=$(( ($(date -d "$END" +%s) - $(date +%s)) / 86400 ))
        if [ "$DAYS" -lt 0 ]; then fail "certificado VENCIDO ($END)"
        elif [ "$DAYS" -lt 14 ]; then warn "certificado vence en $DAYS dias ($END): revisa la renovacion (sudo certbot renew --dry-run)"
        else ok "certificado vence en $DAYS dias"; fi
    fi

    echo "Headers de seguridad:"
    HDRS=$(curl -sI -m 10 "https://$DOMAIN/" || true)
    for h in Strict-Transport-Security X-Frame-Options X-Content-Type-Options Referrer-Policy; do
        if echo "$HDRS" | grep -qi "^$h:"; then ok "$h"; else warn "falta $h (corre 07_B-nginx-security-headers.sh)"; fi
    done
    fi
fi

echo ""
echo "Resultado: $FAILS falla(s), $WARNS aviso(s)"
[ "$FAILS" -eq 0 ]
