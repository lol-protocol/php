# shellcheck shell=bash
# lib/sistema.sh -- El sistema operativo y el firewall.
# Se carga desde lib.sh (source): no se ejecuta solo.

# os_id: "ubuntu 24.04" (o "? ?" si no se puede leer). OS_RELEASE es reemplazable en los tests.
os_id() {
    # shellcheck disable=SC1090
    (. "${OS_RELEASE:-/etc/os-release}" 2> /dev/null; echo "${ID:-?} ${VERSION_ID:-?}")
}

# os_supported: 0 si es Ubuntu 24.04 (la unica version para la que estan hechos estos scripts: php8.3-*, PostgreSQL 16).
os_supported() { [ "$(os_id)" = "ubuntu 24.04" ]; }

# Safe UFW rule (only if ufw is active)
ufw_allow() {
    local rule=$1
    if ! sudo ufw status | grep -q "^Status: active"; then
        echo "WARNING: UFW is not active, skipping rule: $rule"
        return 0
    fi
    sudo ufw allow "$rule" || echo "WARNING: Failed to add UFW rule: $rule"
}
