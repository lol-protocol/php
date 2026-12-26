#!/usr/bin/env bash
# Levanta los 3 componentes del backoffice: microservicio de estadísticas (Java),
# API backend (PHP) y el panel de administración estático (HTML/CSS/JS).
#
# Uso: ./ejecutar.sh [--regenerar]
#   sin opciones  siembra la base solo si todavía no lo está, así que las notas, los
#                 filtros guardados y la configuración de alertas sobreviven a cada arranque
#   --regenerar   recrea los datos semilla desde cero: BORRA esas notas, filtros y
#                 configuración (y el contador de bloqueo del login)
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"

case "${1:-}" in
    "") regenerar=0 ;;
    --regenerar) regenerar=1 ;;
    *) echo "Uso: $0 [--regenerar]" >&2; exit 2 ;;
esac

# Un puerto ocupado por otro programa haría que el "Listo" de más abajo respondiera por él.
_exigir_puerto_libre() {
    if (exec 3<>"/dev/tcp/localhost/$1") 2>/dev/null; then
        echo "El puerto $1 ($2) ya está ocupado: cierra ese programa y vuelve a probar." >&2
        exit 1
    fi
}
if [ "${ESPERAR_SERVICIOS:-1}" != 0 ]; then
    _exigir_puerto_libre 8081 "estadísticas (Java)"
    _exigir_puerto_libre 8000 "la API (PHP)"
    _exigir_puerto_libre 8082 "el panel"
fi

./preparar-postgres.sh

if [ "$regenerar" = 1 ]; then
    echo "Regenerando los datos semilla desde cero (se borran las notas y su registro de auditoría, los filtros guardados y la configuración de alertas)..."
    php datos/generar-datos-semilla.php
else
    php datos/sembrar-si-falta.php
fi

echo "Compilando el microservicio de estadísticas (Java)..."
javac servicio-estadisticas-java/*.java

pids=()
cleanup() {
    echo
    echo "Deteniendo servicios..."
    kill "${pids[@]}" 2>/dev/null || true
}
trap cleanup EXIT INT TERM

(cd servicio-estadisticas-java && java ServicioEstadisticas) &
pids+=($!)

# PHP_CLI_SERVER_WORKERS: el servidor embebido de PHP atiende un solo
# request a la vez por default. El panel ya pide varios endpoints en
# paralelo con Promise.all() (loadAppData() en aplicacion.js) -- sin esto,
# esos pedidos igual se encolan del lado del servidor.
PHP_CLI_SERVER_WORKERS=4 php -S localhost:8000 -t servidor-php/publico servidor-php/publico/index.php &
pids+=($!)

PHP_CLI_SERVER_WORKERS=4 php -S localhost:8082 -t interfaz &
pids+=($!)

# Espera a que cada servicio acepte conexiones antes de decir "Listo" (el de Java puede tardar en arrancar).
_esperar_puerto() {
    for _ in $(seq 1 40); do
        if (exec 3<>"/dev/tcp/127.0.0.1/$1") 2>/dev/null; then return 0; fi
        sleep 0.5
    done
    echo "El servicio de $2 no respondió en el puerto $1 tras 20 segundos." >&2
    exit 1
}
# ESPERAR_SERVICIOS=0 se salta esta espera y la de puertos libres (la prueba de este script corre con servicios falsos).
if [ "${ESPERAR_SERVICIOS:-1}" != 0 ]; then
    _esperar_puerto 8081 "estadísticas (Java)"
    _esperar_puerto 8000 "la API (PHP)"
    _esperar_puerto 8082 "el panel"
fi
echo
echo "Listo:"
echo "  - Panel de administración:       http://localhost:8082 (usuario demo: admin / admin123)"
echo "  - API backend (PHP):             http://localhost:8000/api/session"
echo "  - Servicio de estadísticas (Java): http://localhost:8081/stats?type=login"
echo
echo "Ctrl+C para detener todo."
wait
