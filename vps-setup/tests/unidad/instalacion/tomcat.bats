#!/usr/bin/env bats
# Pruebas de instalacion/tomcat (antes en tests/tomcat.bats).
load ../../helpers

# 02_H: Tomcat solo en 127.0.0.1. server.xml de prueba = el Connector que trae el paquete de Ubuntu (sin "address").
setup() {
    setup_stubs
    export TOMCAT_SERVER_XML="$BATS_TEST_TMPDIR/server.xml"
    make_stub java 'exit 0'
    make_stub sudo 'echo "$*" >> "$SUDO_LOG"; case "$1" in systemctl|apt-get) exit 0 ;; esac; for a in "$@"; do case "$a" in /etc/*|/var/*) [ "$a" = "$TOMCAT_SERVER_XML" ] || exit 0 ;; esac; done; exec "$@"'
    cat > "$TOMCAT_SERVER_XML" <<'EOX'
<Server port="8005" shutdown="SHUTDOWN">
  <Service name="Catalina">
    <Connector port="8080" protocol="HTTP/1.1"
               connectionTimeout="20000"
               redirectPort="8443" />
    <Connector port="8009" protocol="AJP/1.3" address="::1" secretRequired="true" />
  </Service>
</Server>
EOX
}

tomcat() { run bash "$VPS_DIR/02_H-install-tomcat.sh"; }

@test "02_H limita el Connector del 8080 a 127.0.0.1 y reinicia Tomcat para aplicarlo" {
    tomcat
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    grep -q '<Connector port="8080" address="127.0.0.1" protocol="HTTP/1.1"' "$TOMCAT_SERVER_XML"
    grep -q 'connectionTimeout="20000"' "$TOMCAT_SERVER_XML"                 # el resto del Connector, intacto
    grep -q 'port="8009" protocol="AJP/1.3" address="::1"' "$TOMCAT_SERVER_XML"   # otro Connector: no se toca
    [ "$(grep -c 'address="127.0.0.1"' "$TOMCAT_SERVER_XML")" -eq 1 ]
    [[ "$output" == *"configurado para escuchar solo en 127.0.0.1"* ]]
    grep -q 'systemctl restart tomcat10' "$SUDO_LOG"
}

@test "02_H es idempotente: re-correr no duplica el address" {
    tomcat; tomcat
    [ "$status" -eq 0 ]
    [ "$(grep -c 'address="127.0.0.1"' "$TOMCAT_SERVER_XML")" -eq 1 ]
    [[ "$output" == *"ya escuchaba solo en 127.0.0.1"* ]]
}

@test "02_H cambia un address distinto (0.0.0.0) en vez de agregar otro: dos atributos address invalidarian el XML" {
    sed -i 's|<Connector port="8080"|<Connector port="8080" address="0.0.0.0"|' "$TOMCAT_SERVER_XML"
    tomcat
    [ "$status" -eq 0 ]
    grep -q '<Connector port="8080" address="127.0.0.1" protocol' "$TOMCAT_SERVER_XML"
    ! grep -q '0.0.0.0' "$TOMCAT_SERVER_XML"
    [ "$(grep -o 'address=' "$TOMCAT_SERVER_XML" | wc -l)" -eq 2 ]            # el del 8080 y el del AJP
    if command -v xmllint > /dev/null; then xmllint --noout "$TOMCAT_SERVER_XML"; fi
}

@test "02_H con un server.xml distinto (sin Connector 8080) o sin el archivo solo avisa, no falla" {
    echo '<Server/>' > "$TOMCAT_SERVER_XML"
    tomcat
    [ "$status" -eq 0 ]
    [[ "$output" == *"no encuentro el Connector del puerto 8080"* ]]
    rm "$TOMCAT_SERVER_XML"
    tomcat
    [ "$status" -eq 0 ]
    [[ "$output" == *"no se pudo limitar Tomcat a 127.0.0.1"* ]]
}
