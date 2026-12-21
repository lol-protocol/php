#!/usr/bin/env bats
# Pruebas de dominios/dns (antes en tests/improvements.bats).
load ../../helpers

# Mejoras de robustez: argumentos obligatorios, un vhost por dominio, puertos de apps Python,
# 04 sin gastar intentos de Let's Encrypt, log de install-all.
setup() {
    setup_stubs; setup_system_stubs
    export NGINX_DIR="$BATS_TEST_TMPDIR/nginx" SYSTEMD_DIR="$BATS_TEST_TMPDIR/systemd"
    mkdir -p "$NGINX_DIR/sites-available" "$NGINX_DIR/sites-enabled" "$SYSTEMD_DIR"
}

@test "06_C sin IP usa la IP publica detectada; si no se puede detectar, falla en vez de inventarla" {
    make_stub curl 'exit 1'          # ifconfig.me inalcanzable
    run bash "$VPS_DIR/06_C-setup-dns-server.sh" ejemplo.com < /dev/null
    [ "$status" -eq 2 ]
    [[ "$output" == *"IP del VPS"* ]]
    VPS_IP6='no-es-ipv6' run bash "$VPS_DIR/06_C-setup-dns-server.sh" ejemplo.com 203.0.113.7
    [ "$status" -eq 2 ]
}

@test "06_C: si dig esta pero no resuelve, NO pide instalar dnsutils (era engañoso)" {
    make_stub dig 'exit 0'               # dig instalado, sin respuesta
    run bash "$VPS_DIR/06_C-setup-dns-server.sh" ejemplo.com 203.0.113.7 < /dev/null
    [ "$status" -eq 1 ]
    [[ "$output" == *"no se pudo resolver sdns2.ovh.ca"* ]]
    [[ "$output" != *"apt-get install -y dnsutils"* ]]
}

# named-checkzone falla: el sudo falso lo hace fallar y el resto solo se registra
_sudo_zona_invalida() {
    make_stub sudo 'echo "$*" >> "$SUDO_LOG"; case "$1" in named-checkzone) exit 1;; esac; exit 0'
}

@test "06_C valida la zona ANTES de registrarla en named.conf.local" {
    # grep falla: la zona aun no esta registrada, asi que el script la registra (tee -a)
    make_stub sudo 'echo "$*" >> "$SUDO_LOG"; case "$1" in grep) exit 1;; esac; exit 0'
    run bash "$VPS_DIR/06_C-setup-dns-server.sh" ejemplo.com 203.0.113.7 < /dev/null
    [ "$status" -eq 0 ]
    local z r
    z=$(grep -n '^named-checkzone ejemplo.com' "$SUDO_LOG" | head -1 | cut -d: -f1)
    r=$(grep -n '^tee -a /etc/bind/named.conf.local' "$SUDO_LOG" | head -1 | cut -d: -f1)
    [ -n "$z" ] && [ -n "$r" ] && [ "$z" -lt "$r" ]
}

@test "06_C: si la zona no es valida, aborta sin tocar named.conf.local ni reiniciar BIND" {
    _sudo_zona_invalida
    run bash "$VPS_DIR/06_C-setup-dns-server.sh" ejemplo.com 203.0.113.7 < /dev/null
    [ "$status" -ne 0 ]
    # "! grep" no hace fallar el test si no es la ultima linea: se cuenta con -c
    [ "$(grep -c 'named.conf.local' "$SUDO_LOG")" -eq 0 ]
    [ "$(grep -c 'restart named' "$SUDO_LOG")" -eq 0 ]
}
