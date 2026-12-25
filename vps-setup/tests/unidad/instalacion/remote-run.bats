#!/usr/bin/env bats
# Pruebas de instalacion/remote-run (antes en tests/tools.bats).
load ../../helpers

setup() {
    setup_stubs; setup_system_stubs
    export SUDO_EXEC=1
    export MONITOR_BIN="$BATS_TEST_TMPDIR/vps-monitor" MONITOR_CONF="$BATS_TEST_TMPDIR/vps-monitor.conf"
    export MONITOR_CRON="$BATS_TEST_TMPDIR/cron" MONITOR_LOGROTATE="$BATS_TEST_TMPDIR/lr"
}

@test "remote-run --dry-run arma el comando ssh con usuario, puerto, llave y args escapados" {
    cp "$VPS_DIR/remote-run.sh" "$BATS_TEST_TMPDIR/"; mkdir -p "$BATS_TEST_TMPDIR/vps-setup"
    cp "$VPS_DIR/remote-run.sh" "$VPS_DIR/install-all.sh" "$BATS_TEST_TMPDIR/vps-setup/" 2>/dev/null || true
    printf 'VPS_HOST=203.0.113.5\nVPS_USER=deploy\nVPS_PORT=2222\nVPS_KEY=/k/id\n' > "$BATS_TEST_TMPDIR/vps-setup/vps.env"
    run bash "$BATS_TEST_TMPDIR/vps-setup/remote-run.sh" --dry-run install-all.sh ejemplo.com "a b" --yes
    [ "$status" -eq 0 ]
    [[ "$output" == *"-p 2222"* ]]
    [[ "$output" == *"-i /k/id"* ]]
    [[ "$output" == *"deploy@203.0.113.5"* ]]
    [[ "$output" == *'a\ b'* ]]
}

@test "remote-run sube el codigo de Marcalibros solo para 06_E (o 10_A --type marcalibros)" {
    export VPS_HOST=203.0.113.5 VPS_ENV=/no/existe
    run bash "$VPS_DIR/remote-run.sh" --dry-run 06_E-setup-marcalibros-app.sh ejemplo.com
    [ "$status" -eq 0 ]
    [[ "$output" == *"marcalibros-plataforma-pos-brand-identity defamatory-content-review"* ]]
    run bash "$VPS_DIR/remote-run.sh" --dry-run 10_A-add-domain.sh ejemplo.com --type marcalibros
    [[ "$output" == *"defamatory-content-review"* ]]
    run bash "$VPS_DIR/remote-run.sh" --dry-run 10_A-add-domain.sh ejemplo.com --type php
    [[ "$output" != *"defamatory-content-review"* ]]
    run bash "$VPS_DIR/remote-run.sh" --dry-run 08-healthcheck.sh ejemplo.com
    [[ "$output" == *"- vps-setup landing-page |"* ]]
}

@test "remote-run sube astros-3d, efemerides y web-animations solo para 05_B" {
    export VPS_HOST=203.0.113.5 VPS_ENV=/no/existe
    run bash "$VPS_DIR/remote-run.sh" --dry-run 05_B-deploy-paginas-astros.sh ejemplo.com
    [ "$status" -eq 0 ]
    [[ "$output" == *"- vps-setup landing-page astros-3d efemerides web-animations |"* ]]
    run bash "$VPS_DIR/remote-run.sh" --dry-run 05-deploy-landing-page.sh ejemplo.com
    [[ "$output" == *"- vps-setup landing-page |"* ]]
}

@test "remote-run sin VPS_HOST falla con un mensaje claro" {
    VPS_ENV=/no/existe run bash "$VPS_DIR/remote-run.sh" --dry-run install-all.sh
    [ "$status" -eq 1 ]
    [[ "$output" == *"falta VPS_HOST"* ]]
}

@test "remote-run con un script inexistente falla" {
    VPS_HOST=1.2.3.4 VPS_ENV=/no/existe run bash "$VPS_DIR/remote-run.sh" --dry-run no-existe.sh
    [ "$status" -eq 1 ]
}
