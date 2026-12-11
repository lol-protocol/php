#!/bin/bash
set -e

source "$(dirname "$0")/lib.sh"

print_header "02_H" "Instalacion de Apache Tomcat"
echo "NOTA: requiere Java ya instalado (script 02_A-install-java.sh)."
echo ""

check_dependency java "./02_A-install-java.sh"

# tomcat10: servidor de aplicaciones Java -- ejecuta archivos .war (servlets/webapps).
#           Nginx no puede correr Java directamente, por eso Tomcat corre aparte
#           (puerto 8080) y luego Nginx lo expone como reverse proxy (ver 06_D).
# tomcat10-admin: paneles web de administracion (manager/host-manager) de Tomcat
sudo apt-get install -y tomcat10 tomcat10-admin

# Tomcat solo escucha en 127.0.0.1: Nginx le hace de proxy (06_D) y nadie mas debe alcanzarlo, ni siquiera si el
# firewall se apaga o se configura mal. El paquete de Ubuntu trae el Connector del 8080 SIN "address", es decir, en
# TODAS las interfaces (el firewall era lo unico que lo protegia). Es idempotente y respeta un "address" que ya hubiera.
TOMCAT_SERVER_XML=${TOMCAT_SERVER_XML:-/etc/tomcat10/server.xml}
if [ -f "$TOMCAT_SERVER_XML" ]; then
    CONNECTOR=$(sudo sed -n '/<Connector port="8080"/,/\/>/p' "$TOMCAT_SERVER_XML")
    if [ -z "$CONNECTOR" ]; then
        echo "AVISO: no encuentro el Connector del puerto 8080 en $TOMCAT_SERVER_XML: revisa a mano que escuche solo en 127.0.0.1." >&2
    elif grep -q 'address="127.0.0.1"' <<< "$CONNECTOR"; then
        echo "  Tomcat ya escuchaba solo en 127.0.0.1."
    else
        if grep -q 'address=' <<< "$CONNECTOR"; then
            sudo sed -i '/<Connector port="8080"/,/\/>/ s|address="[^"]*"|address="127.0.0.1"|' "$TOMCAT_SERVER_XML"
        else
            sudo sed -i 's|<Connector port="8080"|<Connector port="8080" address="127.0.0.1"|' "$TOMCAT_SERVER_XML"
        fi
        echo "  Tomcat configurado para escuchar solo en 127.0.0.1 ($TOMCAT_SERVER_XML)."
    fi
else
    echo "AVISO: no existe $TOMCAT_SERVER_XML: no se pudo limitar Tomcat a 127.0.0.1." >&2
fi

service_enable_restart tomcat10   # reinicia: aplica la direccion aunque Tomcat ya estuviera corriendo

# NO abrimos el 8080 en UFW: el trafico de loopback (127.0.0.1) no pasa por
# el firewall, asi que "curl http://127.0.0.1:8080" funciona igual sin esta
# regla. Abrir 8080/tcp aqui expondria Tomcat (incluidos /manager y
# /host-manager) directo a internet, saltandose Nginx y cualquier HTTPS o
# header de seguridad. El trafico real debe entrar siempre por Nginx
# (80/443) via reverse proxy -- ver 06_D-setup-tomcat-app.sh.

echo ""
echo "✓ Apache Tomcat instalado y corriendo en 127.0.0.1:8080 (solo local)"
sudo systemctl status tomcat10 --no-pager | head -5
echo ""
echo "Verifica con: curl http://127.0.0.1:8080"
echo ""
echo "Directorios importantes:"
echo "  Webapps:  /var/lib/tomcat10/webapps/"
echo "  Config:   /etc/tomcat10/"
echo "  Logs:     /var/log/tomcat10/"
echo ""
echo "Para exponerlo bajo un dominio con Nginx como reverse proxy,"
echo "usa: ./06_D-setup-tomcat-app.sh tudominio.com"
