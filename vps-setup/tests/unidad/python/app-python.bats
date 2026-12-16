#!/usr/bin/env bats
# Pruebas de python/app-python (antes en tests/improvements.bats).
load ../../helpers

# Mejoras de robustez: argumentos obligatorios, un vhost por dominio, puertos de apps Python,
# 04 sin gastar intentos de Let's Encrypt, log de install-all.
setup() {
    setup_stubs; setup_system_stubs
    export NGINX_DIR="$BATS_TEST_TMPDIR/nginx" SYSTEMD_DIR="$BATS_TEST_TMPDIR/systemd"
    mkdir -p "$NGINX_DIR/sites-available" "$NGINX_DIR/sites-enabled" "$SYSTEMD_DIR"
}

# sudo que ejecuta de verdad lo que escribe en las rutas temporales y simula lo demas
sudo_tmp() { make_stub sudo 'echo "$*" >> "$SUDO_LOG"; case "$1" in -u|systemctl|nginx|chown|ufw|fail2ban-client) exit 0;; esac; for a in "$@"; do case "$a" in /var/*|/etc/*) exit 0;; esac; done; exec "$@"'; }

@test "06_B rechaza un puerto que ya usa otra app y un puerto invalido" {
    printf 'ExecStart=/x/gunicorn --workers 3 --bind 127.0.0.1:8000 app:app\n' > "$SYSTEMD_DIR/otra.service"
    run bash "$VPS_DIR/06_B-setup-python-app.sh" blog blog.ejemplo.com
    [ "$status" -eq 1 ]; [[ "$output" == *"ya lo usa otra"* ]]
    run bash "$VPS_DIR/06_B-setup-python-app.sh" blog blog.ejemplo.com 80
    [ "$status" -eq 2 ]
    ! grep -q "systemctl" "$SUDO_LOG"
}

@test "06_B con un puerto libre lo usa en la unidad y en el proxy" {
    export NOPORT=8001 SUDO_EXEC=1
    make_stub sudo 'echo "$*" >> "$SUDO_LOG"; case "$1" in -u|systemctl|nginx|chown|ufw) exit 0;; esac; for a in "$@"; do case "$a" in /var/*|/etc/*) exit 0;; esac; done; exec "$@"'
    run bash "$VPS_DIR/06_B-setup-python-app.sh" blog blog.ejemplo.com 8001
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    grep -q -- '--bind 127.0.0.1:8001 app:app' "$SYSTEMD_DIR/blog.service"
    grep -q 'proxy_pass http://127.0.0.1:8001;' "$NGINX_DIR/sites-available/blog.ejemplo.com"
    head -1 "$NGINX_DIR/sites-available/blog.ejemplo.com" | grep -qx '# vps-setup: 06_B-python blog'
}

@test "06_B: la primera vez crea app.py; al re-correr (p. ej. otro puerto) conserva tu codigo y actualiza servicio y proxy" {
    export WWW_DIR="$BATS_TEST_TMPDIR/www" NOPORT="8001 8002"; sudo_tmp
    make_stub stat 'if [ "$1" = -c ] && [ "$2" = %U ]; then echo "${FAKE_OWNER:-root}"; else exec /usr/bin/stat "$@"; fi'
    run bash "$VPS_DIR/06_B-setup-python-app.sh" blog blog.ejemplo.com 8001
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    grep -q "Hello from Python App" "$WWW_DIR/blog/app.py"
    echo 'print("MI APP")' > "$WWW_DIR/blog/app.py"
    export FAKE_OWNER=app-blog                      # tras la 1a corrida la carpeta ya es del usuario de la app
    run bash "$VPS_DIR/06_B-setup-python-app.sh" blog blog.ejemplo.com 8002
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    [[ "$output" == *"se conserva tu codigo"* ]]
    [ "$(cat "$WWW_DIR/blog/app.py")" = 'print("MI APP")' ]
    grep -q -- '--bind 127.0.0.1:8002 app:app' "$SYSTEMD_DIR/blog.service"                # el puerto nuevo si
    grep -q 'proxy_pass http://127.0.0.1:8002;' "$NGINX_DIR/sites-available/blog.ejemplo.com"
}
