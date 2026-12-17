#!/usr/bin/env bats
# Pruebas de dominios/purga (antes en tests/domains.bats).
load ../../helpers

setup() {
    setup_stubs
    FAKE="$BATS_TEST_TMPDIR/fake"; mkdir -p "$FAKE"
    cp "$VPS_DIR/10_A-add-domain.sh" "$VPS_DIR/10_B-remove-domain.sh" "$VPS_DIR/lib.sh" "$FAKE/"; cp -r "$VPS_DIR/lib" "$VPS_DIR/plantillas" "$FAKE/"
    export RUN_LOG="$BATS_TEST_TMPDIR/run.log"; : > "$RUN_LOG"
    for s in 03-configure-nginx-site 04-setup-ssl 06_A-setup-php-app 06_B-setup-python-app 06_D-setup-tomcat-app 06_E-setup-marcalibros-app 08-healthcheck; do
        printf '#!/bin/bash\necho "$(basename "$0") $*" >> "$RUN_LOG"\n[ "$FAIL_STEP" = "$(basename "$0")" ] && exit 1\nexit 0\n' > "$FAKE/$s.sh"
    done
    chmod +x "$FAKE"/*.sh
    # arbol falso para 10_B
    export NGINX_DIR="$BATS_TEST_TMPDIR/nginx" WWW_DIR="$BATS_TEST_TMPDIR/www" NGINX_LOG_DIR="$BATS_TEST_TMPDIR/log" \
           SYSTEMD_DIR="$BATS_TEST_TMPDIR/systemd" REMOVED_DIR="$BATS_TEST_TMPDIR/removed" \
           DEPLOY_KEYS_DIR="$BATS_TEST_TMPDIR/keys"
    mkdir -p "$NGINX_DIR/sites-available" "$NGINX_DIR/sites-enabled" "$WWW_DIR/landing-page/ejemplo.com" "$WWW_DIR/miapp" "$NGINX_LOG_DIR/ejemplo.com" "$SYSTEMD_DIR"
    echo conf > "$NGINX_DIR/sites-available/ejemplo.com"
    ln -s "$NGINX_DIR/sites-available/ejemplo.com" "$NGINX_DIR/sites-enabled/ejemplo.com"
    echo hola > "$WWW_DIR/landing-page/ejemplo.com/index.html"
    echo log > "$NGINX_LOG_DIR/ejemplo.com/access.log"
    echo unit > "$SYSTEMD_DIR/miapp.service"
    # 06_A/06_B nombran el vhost como la APP, no como el dominio
    echo appconf > "$NGINX_DIR/sites-available/miapp"
    ln -s "$NGINX_DIR/sites-available/miapp" "$NGINX_DIR/sites-enabled/miapp"
    export SUDO_EXEC=1
}

add() { run bash "$FAKE/10_A-add-domain.sh" "$@"; }

del() { run bash "$FAKE/10_B-remove-domain.sh" "$@"; }

purge_stubs() {
    make_stub psql 'exit 0'
    make_stub id 'if [ "$1" = app-miapp ] && [ "${USER_EXISTS:-1}" = 1 ]; then exit 0; else exec /usr/bin/id "$@"; fi'
    make_stub sudo 'echo "$*" >> "$SUDO_LOG"
if [ "$1" = -u ] && [ "$2" = postgres ]; then
    case "$*" in
        *pg_database*) echo "${DB_EXISTS:-1}" ;;
        *pg_roles*) echo "${ROLE_EXISTS:-1}" ;;
        *pg_dump*) [ "$DUMP_FAIL" = 1 ] && exit 1; echo "DATOS-DEL-DUMP" ;;
    esac
    exit 0
fi
case "$1" in systemctl|nginx) exit 0 ;; esac
exec "$@"'
}

@test "10_B --purge-app: respalda con pg_dump, y despues borra la base, el rol y el usuario" {
    purge_stubs
    del ejemplo.com --app miapp --purge-app --yes
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    d=$(ls -d "$REMOVED_DIR"/ejemplo.com-*)
    [ "$(cat "$d/db/app_miapp.dump")" = DATOS-DEL-DUMP ]; [ "$(stat -c %a "$d/db/app_miapp.dump")" = 600 ]
    dump=$(grep -n 'pg_dump -Fc app_miapp' "$SUDO_LOG" | cut -d: -f1)
    drop=$(grep -n 'dropdb app_miapp' "$SUDO_LOG" | cut -d: -f1)
    [ -n "$dump" ]; [ "$dump" -lt "$drop" ]                       # primero el respaldo
    grep -q 'dropuser app_miapp' "$SUDO_LOG" && grep -q 'userdel app-miapp' "$SUDO_LOG"
    [[ "$output" != *"sudo -u postgres dropdb"* ]]                    # ya no manda a hacerlo a mano
}

@test "10_B --purge-app: si el respaldo falla NO se borra nada (y el dominio ya quedo archivado)" {
    purge_stubs
    DUMP_FAIL=1 del ejemplo.com --app miapp --purge-app --yes
    [ "$status" -eq 1 ]
    [[ "$output" == *"NO se borro la base"* ]]
    ! grep -q 'dropdb' "$SUDO_LOG" && ! grep -q 'dropuser' "$SUDO_LOG" && ! grep -q 'userdel' "$SUDO_LOG"
}

@test "10_B --purge-app sin --yes pide escribir el nombre de la app; otro texto cancela sin tocar nada" {
    purge_stubs
    run bash -c "printf 's\notra\n' | bash '$FAKE/10_B-remove-domain.sh' ejemplo.com --app miapp --purge-app"
    [ "$status" -eq 1 ]
    [[ "$output" == *"No coincide"* ]]
    [ -L "$NGINX_DIR/sites-enabled/ejemplo.com" ]; [ -d "$WWW_DIR/miapp" ]; [ ! -d "$REMOVED_DIR" ]
    ! grep -q 'dropdb' "$SUDO_LOG"
    run bash -c "printf 's\nmiapp\n' | bash '$FAKE/10_B-remove-domain.sh' ejemplo.com --app miapp --purge-app"
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    grep -q 'dropdb app_miapp' "$SUDO_LOG"
}

@test "10_B --purge-app --dry-run lo anuncia y no toca nada" {
    purge_stubs
    del ejemplo.com --app miapp --purge-app --dry-run
    [ "$status" -eq 0 ]
    [[ "$output" == *"BORRAR la base app_miapp"* ]]
    [ -L "$NGINX_DIR/sites-enabled/ejemplo.com" ]; [ ! -d "$REMOVED_DIR" ]
    ! grep -q 'dropdb\|pg_dump' "$SUDO_LOG"
}

@test "10_B --purge-app: base o rol inexistentes no fallan; sin app o con marcalibros se rechaza (2)" {
    purge_stubs
    DB_EXISTS=0 ROLE_EXISTS=0 USER_EXISTS=0 del ejemplo.com --app miapp --purge-app --yes
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    [[ "$output" == *"nada que borrar"* ]]
    ! grep -q 'dropdb\|dropuser\|pg_dump' "$SUDO_LOG"
    del ejemplo.com --purge-app --yes;                        [ "$status" -eq 2 ]
    del ejemplo.com --app marcalibros --purge-app --yes;      [ "$status" -eq 2 ]
}
