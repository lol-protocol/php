#!/usr/bin/env bats
load helpers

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

# ---------------- 10_A ----------------
@test "10_A landing: solo 03 y healthcheck, sin SSL por defecto" {
    add ejemplo.com
    [ "$status" -eq 0 ]
    [ "$(sed 's/ .*//' "$RUN_LOG" | paste -sd,)" = "03-configure-nginx-site.sh,08-healthcheck.sh" ]
    grep -q "03-configure-nginx-site.sh ejemplo.com$" "$RUN_LOG"
    [[ "$output" == *"04-setup-ssl.sh ejemplo.com admin@ejemplo.com"* ]]   # solo como recordatorio
}

@test "10_A --ssl: 04 corre DESPUES del vhost y con el email dado" {
    add ejemplo.com --ssl --email a@ejemplo.com
    [ "$status" -eq 0 ]
    [ "$(sed 's/ .*//' "$RUN_LOG" | paste -sd,)" = "03-configure-nginx-site.sh,04-setup-ssl.sh,08-healthcheck.sh" ]
    grep -q "04-setup-ssl.sh ejemplo.com a@ejemplo.com$" "$RUN_LOG"
}

@test "10_A php/python/tomcat llaman al script correcto con sus argumentos" {
    add ejemplo.com --type php --name tienda
    grep -q "06_A-setup-php-app.sh tienda ejemplo.com$" "$RUN_LOG"
    : > "$RUN_LOG"; add ejemplo.com --type python
    grep -q "06_B-setup-python-app.sh ejemplo-com ejemplo.com$" "$RUN_LOG"    # nombre por defecto
    : > "$RUN_LOG"; add ejemplo.com --type tomcat --context app1
    grep -q "06_D-setup-tomcat-app.sh ejemplo.com app1$" "$RUN_LOG"
}

@test "10_A sugiere quitar con --app solo para php/python (su vhost se llama como la app)" {
    add ejemplo.com --type php --name tienda
    [[ "$output" == *"10_B-remove-domain.sh ejemplo.com --app tienda"* ]]
    add ejemplo.com --type python
    [[ "$output" == *"10_B-remove-domain.sh ejemplo.com --app ejemplo-com"* ]]
    add ejemplo.com
    [[ "$output" == *"10_B-remove-domain.sh ejemplo.com"* ]]; [[ "$output" != *"--app"* ]]
}

@test "10_A --dry-run no ejecuta nada" {
    add ejemplo.com --type php --ssl --dry-run
    [ "$status" -eq 0 ]
    [ ! -s "$RUN_LOG" ]
    [[ "$output" == *"+ ./06_A-setup-php-app.sh ejemplo-com ejemplo.com"* ]]
}

@test "10_A valida entradas antes de ejecutar nada" {
    add "Mal Dominio"; [ "$status" -eq 2 ]
    add ejemplo.com --type ruby; [ "$status" -eq 2 ]
    add ejemplo.com --type php --name 'a;b'; [ "$status" -eq 2 ]
    add ejemplo.com --type tomcat --context '../x'; [ "$status" -eq 2 ]
    add ejemplo.com --email malo; [ "$status" -eq 2 ]
    add ejemplo.com --nope; [ "$status" -eq 2 ]
    add; [ "$status" -eq 2 ]
    add a.com b.com; [ "$status" -eq 2 ]
    [ ! -s "$RUN_LOG" ]
}

@test "10_A si el paso del sitio falla, no sigue con SSL y sale con error" {
    FAIL_STEP=03-configure-nginx-site.sh add ejemplo.com --ssl
    [ "$status" -ne 0 ]
    ! grep -q 04-setup-ssl "$RUN_LOG"
}

@test "10_A un healthcheck con avisos no hace fallar el alta" {
    FAIL_STEP=08-healthcheck.sh add ejemplo.com
    [ "$status" -eq 0 ]
    [[ "$output" == *"AVISO"* ]]
}

# ---------------- 10_B ----------------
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

# ---------------- 10_B --purge-app ----------------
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
