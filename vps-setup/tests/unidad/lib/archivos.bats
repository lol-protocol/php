#!/usr/bin/env bats
# Pruebas de lib/archivos (antes en tests/lib.bats).
load ../../helpers

setup() { setup_stubs; setup_system_stubs; }

run_lib() { run bash -c "source '$VPS_DIR/lib.sh'; $1"; }

@test "deploy_files copia el CONTENIDO (sin anidar la carpeta origen) y fija permisos" {
    src="$BATS_TEST_TMPDIR/landing-page"; dst="$BATS_TEST_TMPDIR/dest"
    mkdir -p "$src/sub" "$dst"; echo hola > "$src/index.html"; echo x > "$src/sub/f.txt"
    SUDO_EXEC=1 run_lib "deploy_files '$src' '$dst'"
    [ "$status" -eq 0 ]
    [ -f "$dst/index.html" ]
    [ ! -e "$dst/landing-page" ]
    [ "$(stat -c %a "$dst/index.html")" = "644" ]
    [ "$(stat -c %a "$dst/sub")" = "755" ]
}

@test "deploy_files falla si el origen no existe" {
    run_lib "deploy_files '$BATS_TEST_TMPDIR/no-existe' '$BATS_TEST_TMPDIR'"
    [ "$status" -eq 1 ]
}

@test "set_conf_line reemplaza, agrega y es idempotente; unset_conf_line la quita" {
    export SUDO_EXEC=1
    make_stub sudo 'exec "$@"'
    f="$BATS_TEST_TMPDIR/c.conf"; printf 'port=10000\nbind=0.0.0.0\n' > "$f"
    run_lib "set_conf_line '$f' bind 127.0.0.1; set_conf_line '$f' bind 127.0.0.1"
    [ "$(grep -c '^bind=' "$f")" -eq 1 ] && grep -qx 'bind=127.0.0.1' "$f" && grep -qx 'port=10000' "$f"
    printf 'port=10000\n' > "$f"; run_lib "set_conf_line '$f' bind 127.0.0.1"
    [ "$(tail -1 "$f")" = 'bind=127.0.0.1' ]
    run_lib "unset_conf_line '$f' bind"
    ! grep -q '^bind=' "$f" && grep -qx 'port=10000' "$f"
}
