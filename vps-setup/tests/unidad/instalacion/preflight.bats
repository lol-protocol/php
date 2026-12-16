#!/usr/bin/env bats
# Pruebas de instalacion/preflight (antes en tests/preflight.bats).
load ../../helpers

# 00-preflight.sh: solo lee. Aqui todo el entorno se simula (SO, RAM, disco, puertos, red, DNS).
setup() {
    setup_stubs; setup_system_stubs
    printf 'ID=ubuntu\nVERSION_ID="24.04"\n' > "$BATS_TEST_TMPDIR/os-release"
    export OS_RELEASE="$BATS_TEST_TMPDIR/os-release" SSH_CONNECTION="198.51.100.7 50000 203.0.113.9 22"
    ram 4000; disco 50
    # apt: hermetico (el espejo de la maquina que corre los tests no debe influir); sin archivos = espejo desconocido
    export APT_SOURCES="$BATS_TEST_TMPDIR/no-hay-ubuntu.sources" APT_SOURCES_LIST="$BATS_TEST_TMPDIR/no-hay-sources.list"
    make_stub ss 'for p in $BUSY; do [[ "$*" == *":$p "* ]] && printf "State Recv-Q Send-Q Local Address:Port Peer\nLISTEN 0 128 0.0.0.0:$p 0.0.0.0:*\n"; done; exit 0'
}

ram()   { printf 'MemTotal:       %s kB\n' "$(( $1 * 1024 ))" > "$BATS_TEST_TMPDIR/meminfo"; export MEMINFO_FILE="$BATS_TEST_TMPDIR/meminfo"; }

disco() { make_stub df "printf 'Filesystem 1024-blocks Used Available Capacity Mounted\n/dev/x 100 1 $(( $1 * 1048576 )) 1%% /\n'"; }

pre()   { run bash "$VPS_DIR/00-preflight.sh" "$@"; }

@test "servidor sano: todo OK, sale 0 y dice como seguir (sin cambiar nada del sistema)" {
    pre ejemplo.com
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    [[ "$output" == *"0 falla(s), 0 aviso(s)"* ]]
    [[ "$output" == *"./install-all.sh ejemplo.com <tu@email.com> --dry-run"* ]]
    ! grep -qE 'apt-get|ufw (allow|limit|enable)|systemctl (start|enable|restart)' "$SUDO_LOG"
}

@test "otra version de Ubuntu es una FALLA; con ALLOW_UNSUPPORTED_OS=1 solo un aviso" {
    printf 'ID=ubuntu\nVERSION_ID="26.04"\n' > "$OS_RELEASE"
    pre; [ "$status" -eq 1 ]; [[ "$output" == *"[FALLA] sistema no soportado (ubuntu 26.04)"* ]]
    ALLOW_UNSUPPORTED_OS=1 pre; [ "$status" -eq 0 ]; [[ "$output" == *"[AVISO] sistema no soportado"* ]]
}

@test "RAM: menos de 900 MB falla, menos de ~2 GB avisa (sin Tomcat ni Whisper), con mas esta OK" {
    ram 500;  pre; [ "$status" -eq 1 ]; [[ "$output" == *"[FALLA] 500 MB de RAM"* ]]
    ram 1500; pre; [ "$status" -eq 0 ]; [[ "$output" == *"[AVISO] 1500 MB de RAM"* ]]; [[ "$output" == *"Tomcat ni Whisper"* ]]
    ram 4000; pre; [[ "$output" == *"[OK]    4000 MB de RAM"* ]]
}

@test "disco: menos de 5 GB falla, menos de 10 avisa (Whisper pide 8 mas), con mas esta OK" {
    disco 3;  pre; [ "$status" -eq 1 ]; [[ "$output" == *"[FALLA] 3 GB libres"* ]]
    disco 7;  pre; [ "$status" -eq 0 ]; [[ "$output" == *"[AVISO] 7 GB libres"* ]]; [[ "$output" == *"Whisper"* ]]
    disco 50; pre; [[ "$output" == *"[OK]    50 GB libres"* ]]
}

@test "SSH en un puerto que no es el 22: FALLA (01 activaria UFW solo con el 22 y te dejaria fuera), salvo que UFW ya lo permita" {
    export SSH_CONNECTION="198.51.100.7 50000 203.0.113.9 2222"
    pre; [ "$status" -eq 1 ]
    [[ "$output" == *"escucha en el puerto 2222"* ]]; [[ "$output" == *"sudo ufw limit 2222/tcp"* ]]
    make_stub sudo 'if [ "$1" = -n ] && [ "$2" = ufw ]; then printf "Status: active\n2222/tcp                    LIMIT       Anywhere\n"; exit 0; fi; exit 0'
    pre; [ "$status" -eq 0 ]; [[ "$output" == *"[OK]    SSH en el puerto 2222 y UFW ya lo permite"* ]]
    export SSH_CONNECTION="198.51.100.7 50000 203.0.113.9 22"
    pre; [[ "$output" == *"SSH en el puerto 22"* ]]
}

@test "sin saber el puerto de SSH solo avisa (no bloquea)" {
    unset SSH_CONNECTION
    make_stub sshd 'exit 1'
    pre; [ "$status" -eq 0 ]; [[ "$output" == *"[AVISO] no se pudo saber en que puerto escucha tu SSH"* ]]
}

@test "puerto 80 ocupado por otro servidor avisa; si es nginx de una instalacion previa, esta OK" {
    make_stub systemctl 'exit 3'                    # nginx NO activo (sin depender de si esta maquina lo tiene instalado)
    BUSY="80" pre
    [ "$status" -eq 0 ]
    [[ "$output" == *"[AVISO] ya hay algo escuchando en el puerto 80"* ]]
    [[ "$output" == *"el puerto 443 esta libre"* ]]
    make_stub nginx 'exit 0'; make_stub systemctl 'exit 0'
    BUSY="80 443" pre
    [[ "$output" == *"[OK]    el puerto 80 lo usa nginx"* ]]; [[ "$output" == *"[OK]    el puerto 443 lo usa nginx"* ]]
}

@test "sin acceso a los repositorios de Ubuntu es FALLA (si el espejo es conocido); sin Let's Encrypt solo un aviso" {
    printf 'Types: deb\nURIs: http://espejo.example/ubuntu/\n' > "$APT_SOURCES"
    make_stub curl 'case "$*" in *ifconfig.me*) echo 203.0.113.9 ;; *letsencrypt*) echo 000 ;; *) echo 200 ;; esac'
    pre; [ "$status" -eq 0 ]; [[ "$output" == *"[AVISO] no se alcanza Let's Encrypt"* ]]; [[ "$output" == *"[OK]    los repositorios de Ubuntu"* ]]
    make_stub curl 'case "$*" in *ifconfig.me*) echo 203.0.113.9 ;; *) echo 000 ;; esac'
    pre; [ "$status" -eq 1 ]; [[ "$output" == *"[FALLA] no se alcanzan los repositorios de Ubuntu"* ]]
}

@test "DNS: apunta aqui = OK; aun no = PENDIENTE (no bloquea); sin dominio no se comprueba; dominio invalido = 2" {
    pre ejemplo.com; [[ "$output" == *"[OK]    ejemplo.com y www.ejemplo.com apuntan a 203.0.113.9"* ]]
    DIGIP=1.2.3.4 pre ejemplo.com
    [ "$status" -eq 0 ]; [[ "$output" == *"[PENDIENTE] ejemplo.com o www.ejemplo.com aun no apuntan"* ]]; [[ "$output" == *"--skip-ssl"* ]]
    pre; [[ "$output" != *"DNS:"* ]]; [[ "$output" == *"<tu-dominio>"* ]]
    pre 'x;y'; [ "$status" -eq 2 ]
    pre a.com b.com; [ "$status" -eq 2 ]
}

@test "sin sudo sin contraseña (y sin ser root) avisa" {
    make_stub id 'if [ "$1" = -u ]; then echo 1000; else exec /usr/bin/id "$@"; fi'
    make_stub sudo 'exit 1'
    pre; [ "$status" -eq 0 ]; [[ "$output" == *"[AVISO] sudo te pedira la contraseña"* ]]
}

@test "SSH en otro puerto con UFW INACTIVO: la regla guardada con 'ufw limit' (que 'ufw status' no lista) se reconoce" {
    export SSH_CONNECTION="198.51.100.7 50000 203.0.113.9 2222"
    make_stub sudo 'if [ "$1 $2 $3" = "-n ufw show" ]; then printf "Added user rules (see \x27ufw status\x27 for running firewall):\nufw limit 2222/tcp\n"; exit 0; fi
if [ "$1 $2" = "-n ufw" ]; then echo "Status: inactive"; exit 0; fi; exit 0'
    pre
    [ "$status" -eq 0 ]
    [[ "$output" == *"[OK]    SSH en el puerto 2222 y UFW ya lo permite"* ]]
    make_stub sudo 'if [ "$1 $2 $3" = "-n ufw show" ]; then printf "Added user rules (see \x27ufw status\x27 for running firewall):\nufw limit 22222/tcp\n"; exit 0; fi; exit 0'
    pre                                            # 22222 no es 2222: no se confunde
    [ "$status" -eq 1 ]
}

@test "sin curl no es una falla: avisa que la red y el DNS se comprueban despues" {
    rm -f "$STUB_BIN/curl"
    mkdir -p "$BATS_TEST_TMPDIR/sincurl"
    for f in /usr/bin/*; do [ "${f##*/}" = curl ] || ln -sf "$f" "$BATS_TEST_TMPDIR/sincurl/${f##*/}"; done
    PATH="$STUB_BIN:$BATS_TEST_TMPDIR/sincurl" run /usr/bin/bash "$VPS_DIR/00-preflight.sh" ejemplo.com
    [ "$status" -eq 0 ]
    [[ "$output" == *"[AVISO] curl no esta instalado todavia"* ]]
    [[ "$output" != *"[FALLA]"* ]]
    [[ "$output" != *"DNS:"* ]]
}

@test "comprueba el espejo de apt que esta configurado, no uno fijo" {
    printf 'Types: deb\nURIs: http://espejo.proveedor.example/ubuntu/\nSuites: noble\n' > "$BATS_TEST_TMPDIR/ubuntu.sources"
    export APT_SOURCES="$BATS_TEST_TMPDIR/ubuntu.sources"
    make_stub curl 'echo "$*" >> "$BATS_TEST_TMPDIR/curl.log"; case "$*" in *ifconfig.me*) echo 203.0.113.9 ;; *) echo 200 ;; esac'
    pre
    [ "$status" -eq 0 ]
    [[ "$output" == *"los repositorios de Ubuntu responden (http://espejo.proveedor.example/ubuntu/)"* ]]
    grep -q 'espejo.proveedor.example' "$BATS_TEST_TMPDIR/curl.log"
    ! grep -q 'archive.ubuntu.com' "$BATS_TEST_TMPDIR/curl.log"
    make_stub curl 'case "$*" in *ifconfig.me*) echo 203.0.113.9 ;; *) echo 000 ;; esac'
    pre
    [ "$status" -eq 1 ]
    [[ "$output" == *"[FALLA] no se alcanzan los repositorios de Ubuntu (http://espejo.proveedor.example/ubuntu/)"* ]]
}

@test "el puerto lo usa otro proceso (ss -p): se nombra; nginx en el 80 no tapa a apache en el 443" {
    make_stub nginx 'exit 0'; make_stub systemctl 'exit 0'
    make_stub ss 'if [[ "$*" == *":80 "* ]]; then printf "State Recv-Q\nLISTEN 0 128 0.0.0.0:80 0.0.0.0:* users:((\"nginx\",pid=10,fd=6))\n"
elif [[ "$*" == *":443 "* ]]; then printf "State Recv-Q\nLISTEN 0 128 0.0.0.0:443 0.0.0.0:* users:((\"apache2\",pid=11,fd=4))\n"; fi; exit 0'
    pre
    [ "$status" -eq 0 ]
    [[ "$output" == *"[OK]    el puerto 80 lo usa nginx"* ]]
    [[ "$output" == *"[AVISO] ya hay apache2 escuchando en el puerto 443"* ]]
}

@test "--help y -h muestran el uso y salen 0" {
    pre --help
    [ "$status" -eq 0 ]
    [[ "$output" == *"Uso: ./00-preflight.sh [dominio]"* ]]
    pre -h
    [ "$status" -eq 0 ]
}

@test "RAM: un VPS de '1 GB' que reporta unos 900 MB solo avisa; por debajo de 700 MB falla" {
    ram 900; pre
    [ "$status" -eq 0 ]
    [[ "$output" == *"[AVISO] 900 MB de RAM"* ]]
    ram 650; pre
    [ "$status" -eq 1 ]
}

@test "espejo desconocido que no responde: AVISO (no FALLA); mirror+file: y sources.list se resuelven al espejo real" {
    make_stub curl 'echo "$*" >> "$BATS_TEST_TMPDIR/curl.log"; case "$*" in *ifconfig.me*) echo 203.0.113.9 ;; *) echo 000 ;; esac'
    pre
    [ "$status" -eq 0 ]
    [[ "$output" == *"[AVISO] no pude saber que espejo usa apt"* ]]
    [[ "$output" != *"[FALLA]"* ]]
    printf 'http://azure.archive.example/ubuntu/\tpriority:1\nhttp://otro.example/ubuntu/\n' > "$BATS_TEST_TMPDIR/apt-mirrors.txt"
    printf 'Types: deb\nURIs: mirror+file:%s\n' "$BATS_TEST_TMPDIR/apt-mirrors.txt" > "$APT_SOURCES"
    : > "$BATS_TEST_TMPDIR/curl.log"
    pre
    [ "$status" -eq 1 ]
    [[ "$output" == *"[FALLA] no se alcanzan los repositorios de Ubuntu (http://azure.archive.example/ubuntu/)"* ]]
    grep -q 'azure.archive.example' "$BATS_TEST_TMPDIR/curl.log"
    rm "$APT_SOURCES"
    printf 'deb [arch=amd64] http://viejo.example/ubuntu noble main\n' > "$APT_SOURCES_LIST"
    pre
    [[ "$output" == *"(http://viejo.example/ubuntu)"* ]]
}
