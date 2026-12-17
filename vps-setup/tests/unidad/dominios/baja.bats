#!/usr/bin/env bats
# Pruebas de dominios/baja (antes en tests/domains.bats).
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

@test "10_B archiva vhost, sitio y logs SIN borrar nada, y desactiva el enlace" {
    del ejemplo.com --yes
    [ "$status" -eq 0 ]
    [ ! -e "$NGINX_DIR/sites-enabled/ejemplo.com" ]; [ ! -L "$NGINX_DIR/sites-enabled/ejemplo.com" ]
    d=$(ls -d "$REMOVED_DIR"/ejemplo.com-*)
    [ "$(cat "$d/sites-available/ejemplo.com")" = conf ]
    [ "$(cat "$d/www/landing-page/ejemplo.com/index.html")" = hola ]
    [ "$(cat "$d/logs/ejemplo.com/access.log")" = log ]
    [ -d "$WWW_DIR/miapp" ]; [ -L "$NGINX_DIR/sites-enabled/miapp" ]   # la app no se toca sin --app
    grep -q "nginx -t" "$SUDO_LOG"; grep -q "systemctl reload nginx" "$SUDO_LOG"
    [[ "$output" == *"certbot delete --cert-name ejemplo.com"* ]]
}

@test "10_B --app archiva tambien la app y la unidad, y detiene el servicio" {
    del ejemplo.com --app miapp --yes
    [ "$status" -eq 0 ]
    d=$(ls -d "$REMOVED_DIR"/ejemplo.com-*)
    [ -d "$d/www/miapp" ]; [ "$(cat "$d/systemd/miapp.service")" = unit ]
    [ ! -e "$WWW_DIR/miapp" ]
    # el vhost con nombre de app tambien se desactiva y se archiva (si no, el sitio seguiria publicado)
    [ ! -L "$NGINX_DIR/sites-enabled/miapp" ]; [ "$(cat "$d/sites-available/miapp")" = appconf ]
    grep -q "systemctl disable --now miapp" "$SUDO_LOG"
}

@test "10_B --dry-run y la negativa a confirmar no tocan nada" {
    del ejemplo.com --dry-run
    [ "$status" -eq 0 ]; [ -L "$NGINX_DIR/sites-enabled/ejemplo.com" ]; [ ! -d "$REMOVED_DIR" ]
    run bash -c "echo n | bash '$FAKE/10_B-remove-domain.sh' ejemplo.com"
    [ "$status" -eq 1 ]; [ -L "$NGINX_DIR/sites-enabled/ejemplo.com" ]; [ -f "$WWW_DIR/landing-page/ejemplo.com/index.html" ]
}

@test "10_B si nginx -t falla sin el sitio, lo restaura y no archiva nada" {
    make_stub sudo 'echo "$*" >> "$SUDO_LOG"; [ "$1" = nginx ] && exit 1; exec "$@"'
    del ejemplo.com --yes
    [ "$status" -eq 1 ]
    [ -L "$NGINX_DIR/sites-enabled/ejemplo.com" ]
    [ -f "$WWW_DIR/landing-page/ejemplo.com/index.html" ]
    [ ! -d "$REMOVED_DIR" ]
    del ejemplo.com --app miapp --yes     # con --app tambien se restaura el vhost de la app
    [ -L "$NGINX_DIR/sites-enabled/miapp" ]
}

@test "10_B no archiva lo que un sitio activo sigue usando (app sin --app) y restaura todo" {
    # como 06_A/06_B: vhost llamado como la app, logs en la carpeta del dominio
    printf 'server { access_log %s/ejemplo.com/access.log; }\n' "$NGINX_LOG_DIR" > "$NGINX_DIR/sites-available/miapp"
    del ejemplo.com --yes
    [ "$status" -eq 1 ]
    [[ "$output" == *"--app"* ]]; [[ "$output" == *"miapp"* ]]
    [ -L "$NGINX_DIR/sites-enabled/ejemplo.com" ]          # se restauro el enlace
    [ -f "$NGINX_LOG_DIR/ejemplo.com/access.log" ]; [ ! -d "$REMOVED_DIR" ]
    del ejemplo.com --app miapp --yes                       # con --app si procede
    [ "$status" -eq 0 ]
    [ ! -L "$NGINX_DIR/sites-enabled/miapp" ]; [ ! -e "$NGINX_LOG_DIR/ejemplo.com" ]
}

@test "10_B sin --app toma la app de la marca del vhost (06_A/06_B) y archiva su carpeta y su servicio" {
    printf '# vps-setup: 06_B-python miapp\nserver { }\n' > "$NGINX_DIR/sites-available/ejemplo.com"
    del ejemplo.com --yes
    [ "$status" -eq 0 ]
    [[ "$output" == *"App detectada en el vhost: miapp"* ]]
    d=$(ls -d "$REMOVED_DIR"/ejemplo.com-*)
    [ -d "$d/www/miapp" ]; [ "$(cat "$d/systemd/miapp.service")" = unit ]; [ ! -e "$WWW_DIR/miapp" ]
    grep -q "systemctl disable --now miapp" "$SUDO_LOG"
}

@test "10_B no toma como app las marcas de landing ni de Tomcat" {
    for mark in "03-landing" "06_D-tomcat ROOT"; do
        rm -rf "$REMOVED_DIR"; : > "$SUDO_LOG"
        printf '# vps-setup: %s\nserver { }\n' "$mark" > "$NGINX_DIR/sites-available/ejemplo.com"
        ln -sfn "$NGINX_DIR/sites-available/ejemplo.com" "$NGINX_DIR/sites-enabled/ejemplo.com"
        mkdir -p "$NGINX_LOG_DIR/ejemplo.com"
        del ejemplo.com --yes
        [ "$status" -eq 0 ]
        [[ "$output" != *"App detectada"* ]]
        [ -d "$WWW_DIR/miapp" ] && ! grep -q "systemctl disable" "$SUDO_LOG"
    done
}

@test "10_B no confunde un dominio con otro que lo contiene como prefijo" {
    mkdir -p "$NGINX_LOG_DIR/ejemplo.com.ar"
    printf 'server { access_log %s/ejemplo.com.ar/access.log; root %s/landing-page/ejemplo.com.ar; }\n' \
        "$NGINX_LOG_DIR" "$WWW_DIR" > "$NGINX_DIR/sites-available/ejemplo.com.ar"
    ln -s "$NGINX_DIR/sites-available/ejemplo.com.ar" "$NGINX_DIR/sites-enabled/ejemplo.com.ar"
    del ejemplo.com --yes
    [ "$status" -eq 0 ]
    [ -L "$NGINX_DIR/sites-enabled/ejemplo.com.ar" ]; [ -d "$NGINX_LOG_DIR/ejemplo.com.ar" ]
}

@test "10_B sin nada del dominio avisa y sale 0; entradas invalidas -> 2" {
    del otro.com --yes
    [ "$status" -eq 0 ]; [[ "$output" == *"No hay nada"* ]]
    del 'x;y' --yes; [ "$status" -eq 2 ]
    del ejemplo.com --app 'A B' --yes; [ "$status" -eq 2 ]
    [ -L "$NGINX_DIR/sites-enabled/ejemplo.com" ]
}

@test "10_B con --app: archivo restringido a root (puede llevar el .env con la clave de la BD) y avisa como quitar usuario y base" {
    del ejemplo.com --app miapp --yes
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    [ "$(stat -c %a "$REMOVED_DIR")" = 700 ]
    [ "$(stat -c %a "$(ls -d "$REMOVED_DIR"/ejemplo.com-*)")" = 700 ]
    [[ "$output" == *"sudo -u postgres dropdb app_miapp && sudo -u postgres dropuser app_miapp"* ]]
    [[ "$output" == *"sudo userdel app-miapp"* ]]
    [[ "$output" == *"pg_dump -Fc app_miapp"* ]]
    ! grep -qE "dropdb|dropuser|userdel" "$SUDO_LOG"          # NO los ejecuta: solo los indica
}

@test "10_B sin --purge-app nunca borra la base ni el usuario" {
    purge_stubs
    del ejemplo.com --app miapp --yes
    [ "$status" -eq 0 ]
    ! grep -q 'dropdb\|dropuser\|userdel\|pg_dump' "$SUDO_LOG"
    [[ "$output" == *"--purge-app"* ]]                                # sugiere como hacerlo
}

@test "10_B --app archiva tambien la copia de la llave de despliegue (10_C), no la borra" {
    mkdir -p "$DEPLOY_KEYS_DIR/miapp"; echo 'LLAVE' > "$DEPLOY_KEYS_DIR/miapp/key"
    del ejemplo.com --app miapp --yes
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    d=$(ls -d "$REMOVED_DIR"/ejemplo.com-*)
    [ "$(cat "$d/deploy-key/miapp/key")" = LLAVE ]; [ ! -e "$DEPLOY_KEYS_DIR/miapp" ]
    [ "$(stat -c %a "$d")" = 700 ]
}
