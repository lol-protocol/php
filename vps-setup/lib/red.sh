# shellcheck shell=bash
# lib/red.sh -- IP publica y DNS.
# Se carga desde lib.sh (source): no se ejecuta solo.

# Get public IP (cached if already fetched this session)
get_public_ip() {
    # Check if already cached in this session
    if [ -n "$CACHED_PUBLIC_IP" ]; then
        echo "$CACHED_PUBLIC_IP"
        return 0
    fi

    local ip
    ip=$(curl -4 -s --max-time 5 ifconfig.me 2>/dev/null || echo "")
    if [ -z "$ip" ]; then
        # Placeholder SIN cachear: un fallo de red momentaneo no debe quedar
        # "pegado" (y exportado a los pasos hijos) para el resto de la corrida.
        echo "TU_IP_PUBLICA"
        return 0
    fi

    # export (not just assign) so child processes started with "bash script.sh"
    # inherit the cached value instead of re-fetching it themselves
    export CACHED_PUBLIC_IP="$ip"
    echo "$ip"
}

# Verifica que $1 y www.$1 resuelvan a la IP $2. Hay que comprobar los DOS por
# separado: certbot pide el certificado para ambos y rechaza TODO si uno falla,
# asi que "alguno de los dos coincide" no basta.
verify_dns_resolution() {
    local domain=$1
    local expected_ip=$2
    local name ips

    for name in "$domain" "www.$domain"; do
        ips=$(dig +short -t A "$name" 2>/dev/null | sort -u)
        if [ -z "$ips" ]; then
            echo "WARNING: $name does not resolve yet. DNS propagation can take 15-60 minutes."
            return 1
        fi
        # Con un CNAME, dig +short lista el alias y luego la(s) IP: basta que este la esperada.
        if ! echo "$ips" | grep -qx "$expected_ip"; then
            echo "WARNING: $name resolves to [${ips//$'\n'/ }], expected $expected_ip"
            return 1
        fi
    done
    return 0
}
