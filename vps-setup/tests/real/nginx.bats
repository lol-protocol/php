#!/usr/bin/env bats
# Nginx REAL: los vhosts y headers que generan los scripts se validan con "nginx -t" y,
# donde se puede, sirviendo trafico de verdad. Es lo mas cercano al VPS sin VPS.
load ../helpers

D1=bats-real-a.example.com
APP=batsrealapp
D2=bats-real-b.example.com
D3=bats-real-c.example.com

setup() { setup_real; }

teardown() {
    nginx_down
    rm -f /etc/php/*/fpm/conf.d/90-vps-setup-uploads.ini
    rm -f /etc/nginx/conf.d/security-headers.conf /etc/nginx/conf.d/server-tokens.conf /etc/nginx/conf.d/performance.conf /etc/nginx/conf.d/00-default-server.conf /etc/nginx/conf.d/bats-real-*.conf
    rm -rf /var/www/marcalibros /var/www/marcalibros.nuevo /var/www/marcalibros.anterior /var/lib/marcalibros /etc/cron.d/marcalibros
    userdel "app-$APP" 2> /dev/null || true
    userdel app-marcalibros 2> /dev/null || true   # lo crea el test real de 06_E
    for n in $D1 $D2 $D3 $APP; do rm -f "/etc/nginx/sites-enabled/$n" "/etc/nginx/sites-available/$n"; done
    rm -rf "/var/www/landing-page/$D1" "/var/www/$APP" "/var/log/nginx/$D1" "/var/log/nginx/$D2" "/var/log/nginx/$D3"
    sed -i "/$D1/d" /etc/hosts 2>/dev/null || true
}

@test "03 + 05 + 07_B: la landing page se sirve de verdad con los 4 headers y .ht bloqueado" {
    run bash "$VPS_DIR/03-configure-nginx-site.sh" $D1;   [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    run bash "$VPS_DIR/07_B-nginx-security-headers.sh";   [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    run bash "$VPS_DIR/05-deploy-landing-page.sh" $D1;    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    nginx_up

    run curl -s -D - -H "Host: $D1" http://127.0.0.1/
    [[ "$output" == *"200 OK"* ]]
    [[ "$output" == *"Initech"* ]]
    for h in Strict-Transport-Security X-Frame-Options X-Content-Type-Options Referrer-Policy; do
        echo "$output" | grep -qi "^$h:" || { echo "falta el header $h"; return 1; }
    done
    # los headers tambien deben ir en respuestas de error ("always")
    run curl -s -o /dev/null -D - -H "Host: $D1" http://127.0.0.1/no-existe
    [[ "$output" == *"404"* ]]
    echo "$output" | grep -qi '^X-Frame-Options:'
    run curl -s -o /dev/null -w '%{http_code}' -H "Host: $D1" http://127.0.0.1/.htaccess
    [ "$output" = "404" ]
    # un .php en la landing ni se ejecuta ni se sirve su codigo: 404
    echo '<?php echo "EJECUTADO"; // clave=secreta' > /var/www/landing-page/$D1/t.php
    run curl -s -w ' %{http_code}' -H "Host: $D1" http://127.0.0.1/t.php
    [[ "$output" == *" 404" ]]; [[ "$output" != *"clave"* ]]
}

@test "03 no deja el vhost anidado: index.html esta en la raiz del dominio (deploy_files real)" {
    bash "$VPS_DIR/03-configure-nginx-site.sh" $D1 > /dev/null
    [ -f "/var/www/landing-page/$D1/index.html" ]
    [ ! -e "/var/www/landing-page/$D1/landing-page" ]
    [ "$(stat -c %a "/var/www/landing-page/$D1/index.html")" = "644" ]
}

@test "06_E: el vhost de Marcalibros pasa nginx -t real y deja el codigo, los datos y el cron" {
    export PHP_POOL_DIR="$BATS_TEST_TMPDIR/pool.d"; mkdir -p "$PHP_POOL_DIR"   # el pool propio: no depende del php-fpm del runner
    # php no esta instalado en el runner: solo hace falta que diga que tiene lo que la app pide
    make_stub php 'case "$1" in -m) printf "gd\nmbstring\nfileinfo\nexif\nzlib\n";; esac'
    run bash "$VPS_DIR/06_E-setup-marcalibros-app.sh" $D2
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    grep -q "root /var/www/marcalibros/marcalibros-plataforma-pos-brand-identity/app/public;" /etc/nginx/sites-available/$D2
    [ -f /var/www/marcalibros/marcalibros-plataforma-pos-brand-identity/app/public/index.php ]
    [ -d /var/lib/marcalibros ]; [ -f /etc/cron.d/marcalibros ]
    run nginx -t
    [ "$status" -eq 0 ]
}

@test "06_A: el vhost PHP pasa nginx -t real, con su socket propio, y no sirve ocultos, vendor/ ni manifiestos" {
    # Sin PostgreSQL ni php-fpm del runner de por medio: esta prueba es del vhost.
    export APP_DB=0 PHP_POOL_DIR="$BATS_TEST_TMPDIR/pool.d"; mkdir -p "$PHP_POOL_DIR"
    run bash "$VPS_DIR/06_A-setup-php-app.sh" $APP $D2
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    grep -q "fastcgi_pass unix:/run/php/app-$APP.sock" /etc/nginx/sites-available/$D2
    run nginx -t
    [ "$status" -eq 0 ]
    # Nginx REAL: lo que hay en la carpeta de la app (el chown real lo hace el servidor; aqui se deja leible)
    A=/var/www/$APP
    mkdir -p $A/.git $A/vendor/x $A/.well-known/acme-challenge
    echo 'url = secreto' > $A/.git/config;  echo 'CLAVE=1' > $A/.env.example
    echo '<?php echo "EJECUTADO";' > $A/vendor/x/run.php;  echo '{}' > $A/composer.json
    echo 'hola' > $A/leeme.txt;  echo 'token' > $A/.well-known/acme-challenge/abc
    chmod -R a+rX $A
    nginx_up
    for f in .git/config .env.example vendor/x/run.php composer.json; do
        run curl -s -w ' %{http_code}' -H "Host: $D2" "http://127.0.0.1/$f"
        [[ "$output" == *" 404" ]] || { echo "$f no dio 404: $output"; return 1; }
        [[ "$output" != *secreto* && "$output" != *CLAVE* && "$output" != *EJECUTADO* ]]
    done
    run curl -s -w ' %{http_code}' -H "Host: $D2" http://127.0.0.1/leeme.txt
    [[ "$output" == "hola"* ]]; [[ "$output" == *" 200" ]]
    run curl -s -w ' %{http_code}' -H "Host: $D2" http://127.0.0.1/.well-known/acme-challenge/abc
    [[ "$output" == "token"* ]]; [[ "$output" == *" 200" ]]           # certbot sigue pudiendo validar
}

@test "06_A --docroot public: Nginx sirve solo esa subcarpeta (lo de fuera de public/ no se alcanza)" {
    export APP_DB=0 PHP_POOL_DIR="$BATS_TEST_TMPDIR/pool.d"; mkdir -p "$PHP_POOL_DIR"
    run bash "$VPS_DIR/06_A-setup-php-app.sh" $APP $D2 --docroot public
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    grep -q "root /var/www/$APP/public;" /etc/nginx/sites-available/$D2
    [ -f /var/www/$APP/public/index.php ]
    echo 'fuera' > /var/www/$APP/privado.txt; echo 'dentro' > /var/www/$APP/public/dentro.txt
    chmod -R a+rX /var/www/$APP
    nginx_up
    run curl -s -w ' %{http_code}' -H "Host: $D2" http://127.0.0.1/privado.txt
    # Lo de fuera de public/ NO se sirve. (Sin PHP-FPM en este test, el respaldo a /index.php da 502; con PHP real lo resuelve la app.)
    [[ "$output" != *fuera* ]]
    [[ "$output" != *" 200" ]]
    run curl -s -w ' %{http_code}' -H "Host: $D2" http://127.0.0.1/dentro.txt
    [[ "$output" == "dentro"* ]]
}

@test "06_D: el proxy a Tomcat pasa nginx -t real y termina el proxy_pass en '/'" {
    run bash "$VPS_DIR/06_D-setup-tomcat-app.sh" $D3 miapp
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    grep -q "proxy_pass http://127.0.0.1:8080/miapp/;" /etc/nginx/sites-available/$D3
    ! grep -q 'manager' /etc/nginx/sites-available/$D3     # con context path no hace falta
    run nginx -t
    [ "$status" -eq 0 ]
}

@test "06_D en la raiz: /manager y /host-manager de Tomcat NO se alcanzan desde internet" {
    run bash "$VPS_DIR/06_D-setup-tomcat-app.sh" $D3
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    nginx -t
    nginx_up
    for p in /manager /manager/html /host-manager/html; do
        run curl -s -o /dev/null -w '%{http_code}' -H "Host: $D3" "http://127.0.0.1$p"
        [ "$output" = "404" ] || { echo "$p -> $output"; return 1; }
    done
    # lo demas sigue yendo a Tomcat (no esta corriendo aqui: 502, no 404 de nginx)
    run curl -s -o /dev/null -w '%{http_code}' -H "Host: $D3" "http://127.0.0.1/otra-ruta"
    [ "$output" = "502" ]
}

@test "07_B: server_tokens off y el vhost por defecto corta Host ajenos sin romper los dominios propios" {
    bash "$VPS_DIR/03-configure-nginx-site.sh" $D1 > /dev/null
    run bash "$VPS_DIR/07_B-nginx-security-headers.sh"; [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    nginx -t
    nginx_up
    run curl -s -D - -o /dev/null -H "Host: $D1" http://127.0.0.1/
    [[ "$output" == *"200"* ]]
    echo "$output" | grep -i '^server:' | grep -qE '^[Ss]erver: nginx\s*$'      # sin /1.24.0
    run curl -s -o /dev/null -w '%{http_code}' -H "Host: desconocido.example.net" http://127.0.0.1/
    [ "$status" -ne 0 ] || [ "$output" = "000" ]                                # 444: conexion cerrada
    run curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1/                # por IP, sin Host de nuestros dominios
    [ "$output" = "000" ]
}

@test "dos dominios conviven (cada uno su vhost y su carpeta)" {
    bash "$VPS_DIR/03-configure-nginx-site.sh" $D1 > /dev/null
    bash "$VPS_DIR/06_D-setup-tomcat-app.sh" $D3 > /dev/null
    run nginx -t
    [ "$status" -eq 0 ]
    [ -e /etc/nginx/sites-enabled/$D1 ]; [ -e /etc/nginx/sites-enabled/$D3 ]
}

@test "08-healthcheck contra un nginx real con certificado: HTTPS, redireccion, cert y headers" {
    command -v openssl > /dev/null || skip "falta openssl"
    bash "$VPS_DIR/03-configure-nginx-site.sh" $D1 > /dev/null
    bash "$VPS_DIR/07_B-nginx-security-headers.sh" > /dev/null
    # certificado autofirmado para el dominio de prueba + vhost 443 y redireccion 80->443
    cert="$BATS_TEST_TMPDIR/c.pem"; key="$BATS_TEST_TMPDIR/k.pem"
    openssl req -x509 -newkey rsa:2048 -nodes -keyout "$key" -out "$cert" -days 30 -subj "/CN=$D1" > /dev/null 2>&1
    rm -f /etc/nginx/sites-enabled/$D1 /etc/nginx/sites-available/$D1   # lo reemplaza el vhost de prueba
    cat > /etc/nginx/conf.d/bats-real-hc.conf <<EOT
server { listen 80; server_name $D1; return 301 https://\$host\$request_uri; }
server { listen 443 ssl; server_name $D1; ssl_certificate $cert; ssl_certificate_key $key;
         root /var/www/landing-page/$D1; index index.html; }
EOT
    echo "127.0.0.1 $D1" >> /etc/hosts
    nginx_up
    export CURL_CA_BUNDLE="$cert"
    run bash "$VPS_DIR/08-healthcheck.sh" $D1
    echo "$output" | grep -q "\[OK\]    https://$D1 responde 200"
    echo "$output" | grep -q "\[OK\]    http://$D1 redirige a HTTPS (301)"
    echo "$output" | grep -qE "\[OK\]    certificado vence en (29|30) dias"
    for h in Strict-Transport-Security X-Frame-Options X-Content-Type-Options Referrer-Policy; do
        echo "$output" | grep -q "\[OK\]    $h" || { echo "$output"; return 1; }
    done
}

@test "10_B: con nginx REAL, quitar un dominio lo archiva, nginx -t sigue OK y el otro dominio sigue sirviendo" {
    bash "$VPS_DIR/03-configure-nginx-site.sh" $D1 > /dev/null
    bash "$VPS_DIR/03-configure-nginx-site.sh" $D3 > /dev/null
    nginx_up
    run curl -s -o /dev/null -w '%{http_code}' -H "Host: $D1" http://127.0.0.1/;  [ "$output" = "200" ]
    export REMOVED_DIR="$BATS_TEST_TMPDIR/removed"
    run bash "$VPS_DIR/10_B-remove-domain.sh" $D1 --yes
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    [ ! -e /etc/nginx/sites-enabled/$D1 ]; [ ! -e /etc/nginx/sites-available/$D1 ]
    d=$(ls -d "$REMOVED_DIR"/$D1-*)
    [ -f "$d/sites-available/$D1" ]; [ -f "$d/www/landing-page/$D1/index.html" ]
    nginx -t
    run curl -s -o /dev/null -w '%{http_code}' -H "Host: $D3" http://127.0.0.1/;  [ "$output" = "200" ]
}

@test "07_E: nginx REAL acepta la config, comprime CSS/JSON/SVG con gzip y no rompe el resto" {
    rm -f /etc/nginx/conf.d/performance.conf
    bash "$VPS_DIR/03-configure-nginx-site.sh" $D1 > /dev/null
    run bash "$VPS_DIR/07_E-nginx-performance.sh"; [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    nginx -t
    printf 'body{color:red}%.0s\n' $(seq 1 200) > /var/www/landing-page/$D1/estilo.css
    printf '{"a":"%s"}' "$(head -c 600 /dev/zero | tr '\0' x)" > /var/www/landing-page/$D1/datos.json
    nginx_up
    for f in estilo.css datos.json; do
        run curl -s -D - -o /dev/null -H "Accept-Encoding: gzip" -H "Host: $D1" "http://127.0.0.1/$f"
        echo "$output" | grep -qi '^content-encoding: gzip' || { echo "$f sin gzip: $output"; return 1; }
        echo "$output" | grep -qi '^vary:.*accept-encoding'
    done
    run curl -s -o /dev/null -w '%{http_code}' -H "Host: $D1" http://127.0.0.1/
    [ "$output" = "200" ]
}

@test "un dominio, un sitio: 06_A sobre un dominio con landing falla y deja la landing intacta; re-correr 06_D vale" {
    bash "$VPS_DIR/03-configure-nginx-site.sh" $D1 > /dev/null
    before=$(md5sum < /etc/nginx/sites-available/$D1)
    run bash "$VPS_DIR/06_A-setup-php-app.sh" $APP $D1
    [ "$status" -eq 1 ]; [[ "$output" == *"ya tiene un sitio (03-landing)"* ]]
    [ "$(md5sum < /etc/nginx/sites-available/$D1)" = "$before" ]
    [ ! -e /var/www/$APP ]
    run bash "$VPS_DIR/06_D-setup-tomcat-app.sh" $D3;  [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    run bash "$VPS_DIR/06_D-setup-tomcat-app.sh" $D3;  [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    nginx -t
}
