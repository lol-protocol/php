#!/usr/bin/env bats
# Pruebas de lib/nginx (antes en tests/lib.bats).
load ../../helpers

setup() { setup_stubs; setup_system_stubs; }

run_lib() { run bash -c "source '$VPS_DIR/lib.sh'; $1"; }

@test "setup_nginx_domain_logs crea la carpeta y NO hace chown (CVE-2016-1247)" {
    run_lib 'setup_nginx_domain_logs ejemplo.com'
    grep -q "mkdir -p /var/log/nginx/ejemplo.com" "$SUDO_LOG"
    ! grep -q "chown" "$SUDO_LOG"
}

@test "nginx_server_head y nginx_proxy_location: salida literal con los \$ de Nginx intactos" {
    run_lib 'nginx_server_head ejemplo.com'
    [[ "$output" == *"server_name ejemplo.com www.ejemplo.com;"* ]]; [[ "$output" == *"listen [::]:80;"* ]]
    [[ "$output" == *"access_log /var/log/nginx/ejemplo.com/access.log;"* ]]
    PROXY_TIMEOUT=90s run_lib 'nginx_proxy_location http://127.0.0.1:8001'
    [[ "$output" == *"proxy_pass http://127.0.0.1:8001;"* ]]; [[ "$output" == *"proxy_read_timeout 90s;"* ]]
    [[ "$output" == *'proxy_set_header Host $host;'* ]]; [[ "$output" == *'X-Forwarded-For $proxy_add_x_forwarded_for;'* ]]
}
