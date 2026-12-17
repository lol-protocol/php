#!/usr/bin/env bats
# Pruebas de instalacion/sistema-base (antes en tests/hardening.bats).
load ../../helpers

setup() {
    setup_stubs; setup_system_stubs; export SUDO_EXEC=1
}

@test "01 configura apt (espera el lock, conserva tus configs) y needrestart automatico" {
    export APT_TUNING_CONF="$BATS_TEST_TMPDIR/90-vps-setup" NEEDRESTART_DIR="$BATS_TEST_TMPDIR/needrestart/conf.d"
    mkdir -p "$BATS_TEST_TMPDIR/needrestart"
    printf 'ID=ubuntu\nVERSION_ID="24.04"\n' > "$BATS_TEST_TMPDIR/os-release"; export OS_RELEASE="$BATS_TEST_TMPDIR/os-release"
    make_stub lsb_release 'echo "Description:	Ubuntu 24.04"'
    run bash "$VPS_DIR/01-system-update.sh"
    [ "$status" -eq 0 ]
    grep -q 'DPkg::Lock::Timeout "300";' "$APT_TUNING_CONF"
    grep -q -- '--force-confold' "$APT_TUNING_CONF"
    grep -qF "\$nrconf{restart} = 'a';" "$NEEDRESTART_DIR/50-vps-setup.conf"
    grep -q "^ufw limit OpenSSH" "$SUDO_LOG"          # SSH con limite de conexiones, no solo "allow"
    ! grep -q "^ufw allow OpenSSH" "$SUDO_LOG"
}

@test "01 se niega a correr en otra version de Ubuntu (26.04 trae PHP 8.5: php8.3-* no existe) salvo ALLOW_UNSUPPORTED_OS=1" {
    printf 'ID=ubuntu\nVERSION_ID="26.04"\n' > "$BATS_TEST_TMPDIR/os-release"
    export OS_RELEASE="$BATS_TEST_TMPDIR/os-release" APT_TUNING_CONF="$BATS_TEST_TMPDIR/90" NEEDRESTART_DIR="$BATS_TEST_TMPDIR/nr/conf.d"
    make_stub lsb_release 'echo "Description:	Ubuntu"'
    run bash "$VPS_DIR/01-system-update.sh"
    [ "$status" -eq 1 ]
    [[ "$output" == *"ubuntu 26.04"* ]]; [[ "$output" == *"Ubuntu 24.04"* ]]
    [ ! -s "$SUDO_LOG" ]                 # no toco nada
    ALLOW_UNSUPPORTED_OS=1 run bash "$VPS_DIR/01-system-update.sh"
    [ "$status" -eq 0 ]
    printf 'ID=ubuntu\nVERSION_ID="24.04"\n' > "$OS_RELEASE"
    : > "$SUDO_LOG"; run bash "$VPS_DIR/01-system-update.sh"
    [ "$status" -eq 0 ]
}
