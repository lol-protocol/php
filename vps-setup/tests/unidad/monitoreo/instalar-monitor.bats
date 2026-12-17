#!/usr/bin/env bats
# Pruebas de monitoreo/instalar-monitor (antes en tests/tools.bats).
load ../../helpers

setup() {
    setup_stubs; setup_system_stubs
    export SUDO_EXEC=1
    export MONITOR_BIN="$BATS_TEST_TMPDIR/vps-monitor" MONITOR_CONF="$BATS_TEST_TMPDIR/vps-monitor.conf"
    export MONITOR_CRON="$BATS_TEST_TMPDIR/cron" MONITOR_LOGROTATE="$BATS_TEST_TMPDIR/lr"
}

@test "09_A instala el monitor, la config (600), el cron cada 15 min y logrotate" {
    run bash "$VPS_DIR/09_A-setup-monitoring.sh" "http://hook.test/abc" "yo@ejemplo.com"
    [ "$status" -eq 0 ]
    [ -x "$MONITOR_BIN" ]
    grep -q 'WEBHOOK_URL="http://hook.test/abc"' "$MONITOR_CONF"
    grep -q 'ALERT_EMAIL="yo@ejemplo.com"' "$MONITOR_CONF"
    [ "$(stat -c %a "$MONITOR_CONF")" = "600" ]
    grep -q "^\*/15 \* \* \* \* root $MONITOR_BIN" "$MONITOR_CRON"
    grep -q "/var/log/vps-monitor.log" "$MONITOR_LOGROTATE"
}

@test "09_A no pisa una configuracion existente" {
    echo 'DISK_WARN=70' > "$MONITOR_CONF"
    run bash "$VPS_DIR/09_A-setup-monitoring.sh" "http://otra"
    [[ "$output" == *"Se conserva"* ]]
    [ "$(cat "$MONITOR_CONF")" = "DISK_WARN=70" ]
}

@test "09_A el monitor instalado funciona con esa config" {
    bash "$VPS_DIR/09_A-setup-monitoring.sh" > /dev/null
    export VPS_MONITOR_CONF="$MONITOR_CONF" VPS_MONITOR_STATE="$BATS_TEST_TMPDIR/st" CERT_DIR="$BATS_TEST_TMPDIR/nocerts"
    make_stub df 'printf "h\n/dev/x 1 1 1 10%% /\n"'
    make_stub free 'printf "h\nMem: 1000 100 0 0 0 900\n"'
    make_stub nproc 'echo 2'
    run "$MONITOR_BIN" --dry-run
    [ "$status" -eq 0 ]
    [[ "$output" == *"OK: sin problemas"* ]]
}
