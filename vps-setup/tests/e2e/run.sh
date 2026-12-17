#!/bin/bash
# Prueba de punta a punta: corre install-all.sh DE VERDAD (apt, systemd, servicios) y luego
# comprueba el resultado desde fuera. SOLO en una maquina desechable con Ubuntu 24.04 y systemd
# (el runner de GitHub Actions, o una VM de prueba): instala paquetes, activa UFW y escribe en /etc.
# Uso: sudo REAL_E2E=1 vps-setup/tests/e2e/run.sh
set -u
[ "${REAL_E2E:-0}" = 1 ] || { echo "Esto instala y modifica el sistema: REAL_E2E=1 para confirmar."; exit 2; }
[ "$(id -u)" = 0 ] || { echo "Correr como root (sudo)."; exit 2; }

VPS_DIR="$(cd "$(dirname "$0")/../.." && pwd)"
D=e2e.example.test           # .test: dominio reservado, nunca resuelve en internet
APP_PHP=tiendae2e; D_PHP=tienda.$D
APP_PY=blog; D_PY=blog.$D; PY_PORT=8011
D_JAVA=java.$D
export INSTALL_STATE_FILE=/tmp/e2e-state/install-all.state
mkdir -p /tmp/e2e-state
FAILS=0

ok()   { echo "  [OK]    $1"; }
fail() { echo "  [FALLA] $1"; FAILS=$((FAILS + 1)); }
OUT=/tmp/e2e-state/check.out
# Si falla, muestra el final de la salida del comando (si no, el error se pierde).
check() {
    local desc=$1; shift
    if "$@" > "$OUT" 2>&1; then ok "$desc"; else fail "$desc"; tail -n 15 "$OUT" | sed 's/^/          | /'; fi
}
http()  { curl -s -o /dev/null -m 10 -w '%{http_code}' -H "Host: $1" "http://127.0.0.1$2"; }
# "nginx reload" es asincrono: justo despues, los workers viejos aun pueden atender con la config
# anterior. Se espera (hasta ~20 s) a que el Host responda lo esperado antes de comprobar.
wait_http() { for _ in $(seq 1 20); do [ "$(http "$1" "$2")" = "$3" ] && return 0; sleep 1; done; return 1; }
step()  { echo; echo "=== $* ==="; }

cd "$VPS_DIR" || exit 2

step "Comprobacion previa (00) en un servidor limpio"
# Solo se exige lo que no depende de internet: una falla de red del runner no debe tumbar el e2e.
PRE=$(./00-preflight.sh "$D" 2>&1 || true)
echo "$PRE" | sed 's/^/    /'
check "00 reconoce Ubuntu 24.04 y deja libres el 80 y el 443" bash -c "echo \"\$1\" | grep -q 'Ubuntu 24.04 LTS' && echo \"\$1\" | grep -q 'puerto 80 esta libre' && echo \"\$1\" | grep -q 'puerto 443 esta libre'" _ "$PRE"
check "00 no da ninguna FALLA que no sea de red" bash -c "! echo \"\$1\" | grep '\[FALLA\]' | grep -v 'repositorios de Ubuntu'" _ "$PRE"
check "00 no cambio nada (UFW sigue inactivo y no hay Nginx de estos scripts)" bash -c "! ufw status | grep -q '^Status: active' && test ! -e /etc/nginx/sites-available/$D" 

step "install-all (con Webmin, sin SSL: $D no tiene DNS publico)"
./install-all.sh "$D" "admin@$D" --yes --with-webmin --skip-ssl < /dev/null
echo "install-all termino con codigo $?"
check "install-all marco los 14 pasos como hechos" test "$(grep -c "^$D"$'\t' "$INSTALL_STATE_FILE")" -eq 14

step "Servicios"
for s in nginx php8.3-fpm postgresql fail2ban webmin; do check "$s activo" systemctl is-active --quiet "$s"; done
check "UFW activo" bash -c 'ufw status | grep -q "Status: active"'
check "fail2ban vigila sshd" fail2ban-client status sshd
for j in recidive nginx-botsearch nginx-http-auth nginx-bad-request; do
    check "fail2ban: jail $j activo" fail2ban-client status "$j"
done
check "UFW limita SSH (LIMIT, no solo ALLOW)" bash -c 'ufw status | grep -E "^OpenSSH +LIMIT"' 
check "Webmin responde en 10000 por localhost (HTTPS)" bash -c 'curl -sk -o /dev/null -w "%{http_code}" https://127.0.0.1:10000/ | grep -qE "^(200|30[0-9])$"'
check "Webmin escucha SOLO en 127.0.0.1" bash -c 'ss -ltn "( sport = :10000 )" | awk "NR>1{print \$4}" | grep -q "^127.0.0.1:10000$" && ! ss -ltn "( sport = :10000 )" | awk "NR>1{print \$4}" | grep -qvE "^127.0.0.1:"'
check "UFW NO tiene regla para el puerto 10000" bash -c '! ufw status | grep -q 10000'
check "apt: espera el lock y conserva configs (01)" grep -q 'Lock::Timeout' /etc/apt/apt.conf.d/90-vps-setup

step "Landing ($D)"
check "responde 200" test "$(http "$D" /)" = 200
# Lectura de los headers: hasta 3 intentos (una vez fallo en CI con la landing en 200 y la lectura vacia; no se
# supo por que). Si tras los intentos sigue vacia, se imprime lo recibido para poder diagnosticarlo.
H=""
for _ in 1 2 3; do
    H=$(curl -s -m 10 -D - -o /dev/null -H "Host: $D" -H 'Accept-Encoding: gzip' http://127.0.0.1/ | tr -d '\r') || true
    grep -qi '^x-frame-options:' <<< "$H" && break
    sleep 2
done
grep -qi '^x-frame-options:' <<< "$H" || { echo "  (headers recibidos tras 3 intentos:)"; sed 's/^/    | /' <<< "$H"; }
for h in Strict-Transport-Security X-Frame-Options X-Content-Type-Options Referrer-Policy; do
    check "header $h" grep -qi "^$h:" <<< "$H"
done
check "gzip (07_E)" grep -qi '^content-encoding: gzip' <<< "$H"
check "sin version de Nginx (server_tokens off)" grep -qiE '^server: nginx$' <<< "$H"
check "un .php en la landing da 404" bash -c "echo '<?php echo 1;' > /var/www/landing-page/$D/t.php; test \"\$(curl -s -o /dev/null -w '%{http_code}' -H 'Host: $D' http://127.0.0.1/t.php)\" = 404"
check "un Host ajeno no recibe respuesta (444)" test "$(http otro.example.net /)" = 000

step "App PHP (06_A)"
check "06_A termina bien" ./06_A-setup-php-app.sh "$APP_PHP" "$D_PHP"
wait_http "$D_PHP" / 200
check "una subida de 5 MB llega a PHP (sin limite seria 413)" bash -c "head -c 5000000 /dev/zero > /tmp/e2e-state/5mb && test \"\$(curl -s -o /dev/null -w '%{http_code}' -H 'Host: $D_PHP' -F f=@/tmp/e2e-state/5mb http://127.0.0.1/)\" = 200"
check "PHP acepta subidas de 20M (90-vps-setup-uploads.ini)" bash -c "php-fpm8.3 -i 2>/dev/null | grep -q 'upload_max_filesize => 20M' || grep -q 'upload_max_filesize = 20M' /etc/php/8.3/fpm/conf.d/90-vps-setup-uploads.ini"
check "el pool www por defecto quedo en ondemand con 2 procesos (02_B)" bash -c "php-fpm8.3 -tt 2>&1 | grep -q 'pm = ondemand' && grep -qx 'pm.max_children = 2' /etc/php/8.3/fpm/pool.d/www.conf"
check "PHP-FPM ejecuta la pagina de prueba" bash -c "curl -s -H 'Host: $D_PHP' http://127.0.0.1/ | grep -q 'PHP-FPM + Nginx funcionando'"
check "la carpeta es de app-$APP_PHP, grupo www-data, 750" test "$(stat -c '%U:%G:%a' /var/www/$APP_PHP)" = "app-$APP_PHP:www-data:750"
check "el pool propio tiene su socket" test -S "/run/php/app-$APP_PHP.sock"
check "el proceso PHP-FPM de la app corre como app-$APP_PHP (no www-data)" bash -c "curl -s -H 'Host: $D_PHP' http://127.0.0.1/ >/dev/null; pgrep -u app-$APP_PHP -f 'php-fpm: pool app-$APP_PHP' >/dev/null"
check "otra app no lee el codigo de esta" bash -c "! sudo -u app-$APP_PY cat /var/www/$APP_PHP/index.php"

step "App Python (06_B, servicio systemd real en el puerto $PY_PORT)"
check "06_B termina bien" ./06_B-setup-python-app.sh "$APP_PY" "$D_PY" "$PY_PORT"
check "servicio $APP_PY activo" systemctl is-active --quiet "$APP_PY"
wait_http "$D_PY" / 200
check "gunicorn responde detras de Nginx" bash -c "curl -s -H 'Host: $D_PY' http://127.0.0.1/ | grep -q 'Hello from Python App'"
check "otra app en el mismo puerto se rechaza" bash -c "! ./06_B-setup-python-app.sh otra otra.$D $PY_PORT < /dev/null"

step "Aislamiento entre apps Python (usuario, carpeta y base de datos propios)"
check "06_B de una segunda app (api, puerto 8012)" ./06_B-setup-python-app.sh api "api.$D" 8012
wait_http "api.$D" / 200
check "el usuario de sistema app-$APP_PY existe sin login (nologin)" bash -c "getent passwd app-$APP_PY | grep -q ':/usr/sbin/nologin$'"
check "gunicorn de $APP_PY corre como app-$APP_PY (no como www-data ni root)" bash -c "test \"\$(stat -c %U /proc/\$(systemctl show -p MainPID --value $APP_PY))\" = app-$APP_PY"
check "su carpeta es solo suya (750) y su .env es 600" bash -c "test \"\$(stat -c '%U %a' /var/www/$APP_PY)\" = 'app-$APP_PY 750' && test \"\$(stat -c '%U %a' /var/www/$APP_PY/.env)\" = 'app-$APP_PY 600'"
check "la app recibe su DATABASE_URL por el entorno del servicio" bash -c "tr '\\0' '\\n' < /proc/\$(systemctl show -p MainPID --value $APP_PY)/environ | grep -q '^DATABASE_URL=postgresql://app_$APP_PY:'"
check "$APP_PY NO puede leer el codigo ni el .env de api" bash -c "! sudo -u app-$APP_PY cat /var/www/api/app.py && ! sudo -u app-$APP_PY cat /var/www/api/.env"
check "api NO puede listar la carpeta de $APP_PY" bash -c "! sudo -u app-api ls /var/www/$APP_PY"
check "$APP_PY se conecta a SU base con su .env" bash -c "set -a; . /var/www/$APP_PY/.env; set +a; cd /; psql \"\$DATABASE_URL\" -tAc 'select current_database()' | grep -qx app_$APP_PY"
check "$APP_PY NO puede entrar a la base de api (sin CONNECT)" bash -c "set -a; . /var/www/$APP_PY/.env; set +a; cd /; ! psql \"\${DATABASE_URL%/*}/app_api\" -tAc 'select 1'"
check "re-correr 06_B conserva el .env (no rota la contrasena)" bash -c "cp /var/www/$APP_PY/.env /tmp/e2e-state/env.antes && ./06_B-setup-python-app.sh $APP_PY $D_PY $PY_PORT && cmp /var/www/$APP_PY/.env /tmp/e2e-state/env.antes"
check "$APP_PY sigue respondiendo tras re-correr" bash -c "sleep 2; curl -s -H 'Host: $D_PY' http://127.0.0.1/ | grep -q 'Hello from Python App'"
check "cambiar el puerto de $APP_PY al re-correr REINICIA el servicio (sin eso: 502)" bash -c "./06_B-setup-python-app.sh $APP_PY $D_PY 8013 > /dev/null && sleep 3 && ss -ltn | grep -q '127.0.0.1:8013' && ! ss -ltn | grep -q '127.0.0.1:$PY_PORT ' && curl -s -H 'Host: $D_PY' http://127.0.0.1/ | grep -q 'Hello from Python App'"

step "Workers de gunicorn segun la RAM real y GUNICORN_WORKERS (06_B)"
check "la unidad usa los workers que calcula lib.sh con la RAM y las CPU reales" bash -c "test \"\$(grep -oE -- '--workers [0-9]+' /etc/systemd/system/$APP_PY.service | cut -d' ' -f2)\" = \"\$(bash -c 'source ./lib.sh; gunicorn_workers')\""
check "los workers estan entre 2 y 2xCPU+1" bash -c "w=\$(grep -oE -- '--workers [0-9]+' /etc/systemd/system/$APP_PY.service | cut -d' ' -f2); [ \$w -ge 2 ] && [ \$w -le \$((\$(nproc) * 2 + 1)) ]"
check "GUNICORN_WORKERS=3 al re-correr deja 3 workers de verdad (procesos hijos de gunicorn)" bash -c "GUNICORN_WORKERS=3 ./06_B-setup-python-app.sh $APP_PY $D_PY 8013 > /dev/null && sleep 4 && grep -q -- '--workers 3 ' /etc/systemd/system/$APP_PY.service && test \"\$(pgrep -P \$(systemctl show -p MainPID --value $APP_PY) | wc -l)\" = 3"
check "un GUNICORN_WORKERS invalido se rechaza antes de tocar la unidad" bash -c "cp /etc/systemd/system/$APP_PY.service /tmp/e2e-state/unit.antes; ! GUNICORN_WORKERS='3; x' ./06_B-setup-python-app.sh $APP_PY $D_PY 8013 && cmp /etc/systemd/system/$APP_PY.service /tmp/e2e-state/unit.antes"

step "10_B --purge-app (PostgreSQL y usuario reales): respaldo y luego borrado"
D_API=api.$D
check "se guarda un dato en la base de api" bash -c "sudo -u postgres psql -q -d app_api -c 'create table t(a int); insert into t values (42);'"
check "--purge-app --dry-run no toca nada" bash -c "./10_B-remove-domain.sh $D_API --purge-app --dry-run | grep -q 'BORRAR la base app_api' && id app-api"
check "--purge-app --yes termina bien" ./10_B-remove-domain.sh "$D_API" --purge-app --yes
wait_http "$D_API" / 000
check "el respaldo existe (600), solo root, y trae el dato" bash -c "d=\$(ls -d /var/backups/vps-setup/removed/$D_API-* | tail -1); test \"\$(stat -c %a \$d/db/app_api.dump)\" = 600 && test \"\$(stat -c %a \$d)\" = 700 && pg_restore -f - \$d/db/app_api.dump | grep -q '^42'"
check "la base, el rol y el usuario de sistema de api ya no existen" bash -c "test -z \"\$(sudo -u postgres psql -tAc \"select 1 from pg_database where datname='app_api'\")\" && test -z \"\$(sudo -u postgres psql -tAc \"select 1 from pg_roles where rolname='app_api'\")\" && ! id app-api"
check "el servicio y el sitio de api ya no estan" bash -c "! systemctl is-active --quiet api && test \"\$(curl -s -o /dev/null -m 10 -w '%{http_code}' -H 'Host: $D_API' http://127.0.0.1/)\" = 000"
check "las demas apps siguen intactas ($APP_PY responde y conserva su base)" bash -c "curl -s -H 'Host: $D_PY' http://127.0.0.1/ | grep -q 'Hello from Python App' && set -a && . /var/www/$APP_PY/.env && set +a && cd / && psql \"\$DATABASE_URL\" -tAc 'select 1' | grep -qx 1"

step "Despliegue por git (10_C) con un usuario de sistema real"
REPO_E2E=/tmp/e2e-state/blog-repo
mk_repo_v() { # mk_repo_v <texto>: deja app.py (con "app") y requirements.txt en el repo, como app-blog
    printf 'from flask import Flask\napp = Flask(__name__)\n\n@app.route("/")\ndef r():\n    return "%s"\n' "$1" > "$REPO_E2E/app.py"
    echo flask > "$REPO_E2E/requirements.txt"
    git -C "$REPO_E2E" add -A && git -C "$REPO_E2E" -c user.name=e2e -c user.email=e2e@example.test commit -q -m "$1"
    chown -R "app-$APP_PY:app-$APP_PY" "$REPO_E2E"
}
check "se arma un repositorio local de prueba" bash -c "rm -rf $REPO_E2E && git init -q -b main $REPO_E2E && true"
mk_repo_v "DESPLEGADO v1"
check "10_C despliega la app (usuario real, git real, pip real)" env DEPLOY_ALLOW_LOCAL=1 ./10_C-deploy-app.sh "$APP_PY" --repo "$REPO_E2E"
wait_http "$D_PY" / 200
check "Nginx sirve el codigo desplegado" bash -c "sleep 2; curl -s -H 'Host: $D_PY' http://127.0.0.1/ | grep -q 'DESPLEGADO v1'"
check "los archivos son del usuario de la app" bash -c "test \"\$(stat -c %U /var/www/$APP_PY/app.py)\" = app-$APP_PY"
check "la pagina de ejemplo se aparto (no se borro) y el .env sigue" bash -c "grep -q 'Hello from Python App' /var/backups/vps-setup/deploy/$APP_PY-*/app.py && grep -q '^DATABASE_URL=' /var/www/$APP_PY/.env"
mk_repo_v "DESPLEGADO v2"
check "re-correr sin argumentos actualiza (como un pull)" env DEPLOY_ALLOW_LOCAL=1 ./10_C-deploy-app.sh "$APP_PY"
check "Nginx sirve la version nueva" bash -c "sleep 2; curl -s -H 'Host: $D_PY' http://127.0.0.1/ | grep -q 'DESPLEGADO v2'"
check "un repo con .env se rechaza y deja el codigo como estaba" bash -c "echo 'X=1' > $REPO_E2E/.env && git -C $REPO_E2E add -f .env && git -C $REPO_E2E -c user.name=e -c user.email=e@example.test commit -q -m env && chown -R app-$APP_PY:app-$APP_PY $REPO_E2E && ! DEPLOY_ALLOW_LOCAL=1 ./10_C-deploy-app.sh $APP_PY && grep -q 'DESPLEGADO v2' /var/www/$APP_PY/app.py && grep -q '^DATABASE_URL=' /var/www/$APP_PY/.env"

step "Tomcat (02_H + 06_D en la raiz)"
check "02_H termina bien" ./02_H-install-tomcat.sh
check "06_D termina bien" ./06_D-setup-tomcat-app.sh "$D_JAVA"
wait_http "$D_JAVA" / 200
check "Tomcat responde por Nginx" test "$(http "$D_JAVA" /)" = 200
check "/manager/html NO se alcanza (404)" test "$(http "$D_JAVA" /manager/html)" = 404
check "Tomcat no queda expuesto en 8080 desde fuera (UFW sin regla)" bash -c '! ufw status | grep -q 8080'
check "Tomcat escucha SOLO en 127.0.0.1:8080 (no en todas las interfaces: no depende del firewall)" bash -c 'for _ in $(seq 1 30); do ss -ltnH "( sport = :8080 )" | grep -q . && break; sleep 1; done; L=$(ss -ltnH "( sport = :8080 )" | awk "{print \$4}"); echo "escucha en: $L"; echo "$L" | grep -qE "^(127\.0\.0\.1|\[::ffff:127\.0\.0\.1\]):8080$" && ! echo "$L" | grep -qE "^(\*|0\.0\.0\.0|\[::\]):8080$"'

step "Marcalibros (06_E): usuario, pool PHP-FPM y datos propios"
D_MB=mb.$D
check "06_E termina bien" ./06_E-setup-marcalibros-app.sh "$D_MB"
wait_http "$D_MB" / 200
check "Marcalibros responde por Nginx" test "$(http "$D_MB" /)" = 200
check "los datos son de app-marcalibros, 750" test "$(stat -c '%U:%a' /var/lib/marcalibros)" = "app-marcalibros:750"
check "el pool propio tiene su socket" test -S /run/php/app-marcalibros.sock
check "PHP-FPM atiende como app-marcalibros (no www-data)" pgrep -u app-marcalibros -f 'php-fpm: pool app-marcalibros'
check "la limpieza diaria corre como app-marcalibros" grep -q '^17 3 \* \* \* app-marcalibros ' /etc/cron.d/marcalibros
check "otra app no lee los datos de Marcalibros" bash -c "! sudo -u app-$APP_PY ls /var/lib/marcalibros"

step "DNS propio (06_C, BIND real; el secundario de OVH se resuelve por internet)"
check "06_C termina bien" env VPS_IP6=2001:db8::7 ./06_C-setup-dns-server.sh "$D" 203.0.113.7
check "named habilitado al arranque" systemctl is-enabled --quiet named
check "BIND responde el registro A" test "$(dig @127.0.0.1 +short "$D" A)" = 203.0.113.7
check "BIND responde CAA (solo Let's Encrypt)" bash -c "dig @127.0.0.1 +short '$D' CAA | grep -q letsencrypt.org"
check "BIND responde AAAA" test "$(dig @127.0.0.1 +short "www.$D" AAAA)" = 2001:db8::7
check "BIND no es resolvedor abierto (REFUSED)" bash -c "dig @127.0.0.1 +time=3 +tries=1 example.org A | grep -q REFUSED"

step "Alta y baja de dominios (10_A / 10_B)"
check "10_A agrega un dominio" ./10_A-add-domain.sh "nuevo.$D"
wait_http "nuevo.$D" / 200
check "el dominio nuevo responde 200" test "$(http "nuevo.$D" /)" = 200
check "10_B lo archiva" ./10_B-remove-domain.sh "nuevo.$D" --yes
wait_http "nuevo.$D" / 000
check "tras 10_B ya no se sirve" test "$(http "nuevo.$D" /)" = 000
check "la landing sigue en 200" test "$(http "$D" /)" = 200
check "nginx -t sigue OK" nginx -t

step "Tope del journal de systemd (07_D)"
check "07_D dejo el tope de 200M en el drop-in" grep -qx 'SystemMaxUse=200M' /etc/systemd/journald.conf.d/vps-setup.conf
check "systemd lo ve en la configuracion efectiva de journald" bash -c "systemd-analyze cat-config systemd/journald.conf | grep -qx 'SystemMaxUse=200M'"
check "journald sigue activo y responde tras el reinicio" bash -c "systemctl is-active --quiet systemd-journald && journalctl --disk-usage"

step "Monitoreo (09_A) y healthcheck sin dominio (08)"
check "09_A termina bien" ./09_A-setup-monitoring.sh
check "vps-monitor --dry-run sin problemas" bash -c 'vps-monitor --dry-run | grep -q "OK: sin problemas"'
check "08-healthcheck (sin dominio) sin fallas" ./08-healthcheck.sh

echo
echo "Resultado e2e: $FAILS falla(s)"
[ "$FAILS" -eq 0 ]
