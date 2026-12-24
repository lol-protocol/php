#!/usr/bin/env bats
# Pruebas de instalacion/webmin (antes en tests/hardening.bats).
load ../../helpers

setup() {
    setup_stubs; setup_system_stubs; export SUDO_EXEC=1
    # El curl de prueba deja un archivo vacio: esta es su suma (la real esta fijada en 02_J).
    WEBMIN_SETUP_SHA256=$(printf '' | sha256sum | cut -d' ' -f1); export WEBMIN_SETUP_SHA256
}

# sudo que EJECUTA de verdad solo lo que toca el miniserv.conf de prueba y simula el resto
webmin_sudo() {
    export WEBMIN_CONF="$BATS_TEST_TMPDIR/miniserv.conf" UFW_OUT="$BATS_TEST_TMPDIR/ufw.out"
    printf 'port=10000\nlisten=10000\n' > "$WEBMIN_CONF"
    printf 'Status: active\n' > "$UFW_OUT"
    make_stub apt-cache 'exit 0'
    make_stub sudo 'echo "$*" >> "$SUDO_LOG"
case "$1" in
    sed|grep|tee) for a in "$@"; do [ "$a" = "$WEBMIN_CONF" ] && exec "$@"; done ;;
    ufw) [ "$2" = status ] && cat "$UFW_OUT" ;;
esac
exit 0'
}

@test "02_J no usa una ruta fija en /tmp para el script que ejecuta como root" {
    ! grep -qE '/tmp/(setup-repos|webmin-setup)' "$VPS_DIR/02_J-install-webmin.sh"
    grep -q 'mktemp -d' "$VPS_DIR/02_J-install-webmin.sh"
}

@test "02_J por defecto: Webmin escucha SOLO en localhost (bind=127.0.0.1), sin regla de UFW, y explica el tunel SSH" {
    setup_stubs; setup_system_stubs; webmin_sudo
    run bash "$VPS_DIR/02_J-install-webmin.sh" < /dev/null
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    grep -qx 'bind=127.0.0.1' "$WEBMIN_CONF"
    [ "$(grep -c '^bind=' "$WEBMIN_CONF")" -eq 1 ]
    grep -qx 'port=10000' "$WEBMIN_CONF"                         # lo demas de la config intacto
    ! grep -q "ufw allow" "$SUDO_LOG"
    grep -q "systemctl restart webmin" "$SUDO_LOG"               # miniserv.conf solo se relee al reiniciar
    [[ "$output" == *"ssh -L 10000:localhost:10000"* ]]; [[ "$output" == *"https://localhost:10000"* ]]
    [[ "$output" != *"AVISO DE SEGURIDAD"* ]]
}

@test "02_J es idempotente: re-correr no duplica el bind, y quita la regla abierta de una instalacion anterior" {
    setup_stubs; setup_system_stubs; webmin_sudo
    printf 'port=10000\nbind=0.0.0.0\n' > "$WEBMIN_CONF"
    printf 'Status: active\n10000/tcp                   ALLOW       Anywhere\n' > "$UFW_OUT"
    run bash "$VPS_DIR/02_J-install-webmin.sh" < /dev/null
    run bash "$VPS_DIR/02_J-install-webmin.sh" < /dev/null
    [ "$status" -eq 0 ]
    [ "$(grep -c '^bind=' "$WEBMIN_CONF")" -eq 1 ] && grep -qx 'bind=127.0.0.1' "$WEBMIN_CONF"
    grep -q "ufw delete allow 10000/tcp" "$SUDO_LOG"
}

@test "02_J WEBMIN_ALLOW_FROM: escucha en todas las interfaces y UFW solo deja pasar a esa IP" {
    setup_stubs; setup_system_stubs; webmin_sudo
    printf 'port=10000\nbind=127.0.0.1\n' > "$WEBMIN_CONF"
    WEBMIN_ALLOW_FROM=203.0.113.5 run bash "$VPS_DIR/02_J-install-webmin.sh" < /dev/null
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    ! grep -q '^bind=' "$WEBMIN_CONF"                            # quitado el bind de localhost
    grep -q "ufw allow from 203.0.113.5 to any port 10000 proto tcp" "$SUDO_LOG"
    ! grep -q "ufw allow 10000/tcp" "$SUDO_LOG"
    [[ "$output" == *"solo desde 203.0.113.5"* ]]; [[ "$output" != *"AVISO DE SEGURIDAD"* ]]
}

@test "02_J WEBMIN_PUBLIC=1: abierto a todo internet, y lo avisa" {
    setup_stubs; setup_system_stubs; webmin_sudo
    WEBMIN_PUBLIC=1 run bash "$VPS_DIR/02_J-install-webmin.sh" < /dev/null
    [ "$status" -eq 0 ]
    ! grep -q '^bind=' "$WEBMIN_CONF"
    grep -q "ufw allow 10000/tcp" "$SUDO_LOG"
    [[ "$output" == *"AVISO DE SEGURIDAD"* ]]
}

@test "02_J WEBMIN_ALLOW_FROM y WEBMIN_PUBLIC=1 a la vez se rechazan antes de instalar nada" {
    setup_stubs; setup_system_stubs; webmin_sudo
    WEBMIN_ALLOW_FROM=203.0.113.5 WEBMIN_PUBLIC=1 run bash "$VPS_DIR/02_J-install-webmin.sh" < /dev/null
    [ "$status" -eq 2 ]
    ! grep -q "apt-get install" "$SUDO_LOG"
}

@test "02_J rechaza un WEBMIN_ALLOW_FROM invalido antes de tocar el firewall" {
    setup_stubs; setup_system_stubs; export SUDO_EXEC=0
    WEBMIN_ALLOW_FROM='1.2.3.4; rm -rf /' run bash "$VPS_DIR/02_J-install-webmin.sh"
    [ "$status" -eq 2 ]
    ! grep -q "ufw allow" "$SUDO_LOG"
    ! grep -q "apt-get install" "$SUDO_LOG"     # ni siquiera llega a instalar
}

@test "02_J llama al instalador de Webmin con --force (sin la pregunta y/N que bloquea por ssh -t)" {
    setup_stubs; setup_system_stubs; export SUDO_EXEC=0
    make_stub apt-cache 'exit 0'
    run bash "$VPS_DIR/02_J-install-webmin.sh" < /dev/null
    [ "$status" -eq 0 ]
    grep -qE '^sh .*/webmin-setup-repo\.sh --force$' "$SUDO_LOG"
}

@test "02_J baja el instalador de Webmin de un commit fijo, no de master" {
    grep -q 'raw.githubusercontent.com/webmin/webmin/$WEBMIN_SETUP_COMMIT/webmin-setup-repo.sh' "$VPS_DIR/02_J-install-webmin.sh"
    ! grep -q 'webmin/webmin/master' "$VPS_DIR/02_J-install-webmin.sh"
    grep -qE '^WEBMIN_SETUP_COMMIT=\$\{WEBMIN_SETUP_COMMIT:-[0-9a-f]{40}\}' "$VPS_DIR/02_J-install-webmin.sh"
    grep -qE '^WEBMIN_SETUP_SHA256=\$\{WEBMIN_SETUP_SHA256:-[0-9a-f]{64}\}' "$VPS_DIR/02_J-install-webmin.sh"
}

@test "02_J no ejecuta el instalador de Webmin si su SHA-256 no coincide" {
    setup_stubs; setup_system_stubs; export SUDO_EXEC=0
    make_stub apt-cache 'exit 0'
    CURL_BODY='echo otro script' run bash "$VPS_DIR/02_J-install-webmin.sh" < /dev/null
    [ "$status" -eq 1 ]
    [[ "$output" == *"no coincide con el SHA-256"* ]]
    ! grep -q "webmin-setup-repo.sh" "$SUDO_LOG"
    ! grep -q "apt-get install" "$SUDO_LOG"
}

@test "02_J rechaza un commit o una suma de Webmin mal escritos" {
    setup_stubs; setup_system_stubs; export SUDO_EXEC=0
    WEBMIN_SETUP_COMMIT='master; rm -rf /' run bash "$VPS_DIR/02_J-install-webmin.sh" < /dev/null
    [ "$status" -eq 2 ]
    WEBMIN_SETUP_SHA256=abc run bash "$VPS_DIR/02_J-install-webmin.sh" < /dev/null
    [ "$status" -eq 2 ]
    ! grep -q "webmin-setup-repo.sh" "$SUDO_LOG"
}

@test "02_J falla CLARO si el repo de Webmin no quedo configurado (el instalador sale 0 aunque falle)" {
    setup_stubs; setup_system_stubs; export SUDO_EXEC=0
    make_stub apt-cache 'exit 100'      # 'webmin' no aparece en apt
    run bash "$VPS_DIR/02_J-install-webmin.sh" < /dev/null
    [ "$status" -eq 1 ]
    [[ "$output" == *"repositorio de Webmin no quedo configurado"* ]]
    ! grep -q "apt-get install -y --install-recommends webmin" "$SUDO_LOG"
    ! grep -q "ufw allow" "$SUDO_LOG"
}
