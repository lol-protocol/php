#!/usr/bin/env bats
# Pruebas de seguridad/logs (antes en tests/hardening.bats).
load ../../helpers

setup() {
    setup_stubs; setup_system_stubs; export SUDO_EXEC=1
    # 07_D: el drop-in de journald va a una carpeta de prueba, y "journalctl --vacuum-size" no se ejecuta de verdad
    # (con SUDO_EXEC=1 recortaria el journal REAL de la maquina que corre los tests): solo se registra.
    export JOURNALD_CONF_DIR="$BATS_TEST_TMPDIR/journald.conf.d"
    make_stub journalctl 'echo "journalctl $*" >> "$SUDO_LOG"'
}

@test "07_D cubre los logs POR DOMINIO (el logrotate de nginx no los cubre)" {
    export LOGROTATE_CONF="$BATS_TEST_TMPDIR/nginx-domains"
    run bash "$VPS_DIR/07_D-setup-logrotate.sh"
    [ "$status" -eq 0 ]
    grep -qF '/var/log/nginx/*/*.log {' "$LOGROTATE_CONF"
    grep -q "rotate 14" "$LOGROTATE_CONF"
    grep -q "create 0640 www-data adm" "$LOGROTATE_CONF"
    grep -q "invoke-rc.d nginx rotate" "$LOGROTATE_CONF"
}

@test "07_D la configuracion es valida para logrotate (si esta instalado)" {
    command -v logrotate > /dev/null || skip "logrotate no instalado"
    export LOGROTATE_CONF="$BATS_TEST_TMPDIR/nginx-domains"
    bash "$VPS_DIR/07_D-setup-logrotate.sh" > /dev/null
    /usr/sbin/logrotate -d "$LOGROTATE_CONF" > /dev/null 2>&1 || logrotate -d "$LOGROTATE_CONF" > /dev/null 2>&1
}

@test "07_D limita el journal de systemd con un drop-in propio (200M por defecto) y reinicia journald" {
    export LOGROTATE_CONF="$BATS_TEST_TMPDIR/nginx-domains" JOURNALD_CONF_DIR="$BATS_TEST_TMPDIR/journald.conf.d"
    run bash "$VPS_DIR/07_D-setup-logrotate.sh"
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    f="$JOURNALD_CONF_DIR/vps-setup.conf"
    grep -qx '\[Journal\]' "$f" && grep -qx 'SystemMaxUse=200M' "$f"
    [ "$(grep -c '^SystemMaxUse=' "$f")" -eq 1 ]
    grep -q 'systemctl restart systemd-journald' "$SUDO_LOG"
    grep -q 'journalctl --vacuum-size=200M' "$SUDO_LOG"
    [[ "$output" == *"Journal de systemd limitado a 200M"* ]]
}

@test "07_D: JOURNAL_MAX_USE cambia el tope, re-correr no duplica nada y un valor invalido se rechaza antes de tocar nada" {
    export LOGROTATE_CONF="$BATS_TEST_TMPDIR/nginx-domains" JOURNALD_CONF_DIR="$BATS_TEST_TMPDIR/journald.conf.d"
    JOURNAL_MAX_USE=1G bash "$VPS_DIR/07_D-setup-logrotate.sh" > /dev/null
    JOURNAL_MAX_USE=1G bash "$VPS_DIR/07_D-setup-logrotate.sh" > /dev/null
    f="$JOURNALD_CONF_DIR/vps-setup.conf"
    grep -qx 'SystemMaxUse=1G' "$f" && [ "$(grep -c '^SystemMaxUse=' "$f")" -eq 1 ]
    : > "$SUDO_LOG"
    JOURNAL_MAX_USE='200M; rm' run bash "$VPS_DIR/07_D-setup-logrotate.sh"
    [ "$status" -eq 2 ]
    [ ! -s "$SUDO_LOG" ] && grep -qx 'SystemMaxUse=1G' "$f"
}
