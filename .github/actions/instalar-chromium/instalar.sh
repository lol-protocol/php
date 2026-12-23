#!/usr/bin/env bash
# Instala el Chromium de Playwright con hasta tres intentos de cinco minutos: el espejo de apt a veces no resuelve o se
# cuelga (fallo de red del runner). LIMITE y PAUSA (segundos) son para las pruebas.
set -euo pipefail

limite="${LIMITE:-300}"
pausa="${PAUSA:-20}"

# El global solo si la carpeta no trae el suyo.
playwright=(npx playwright)
if [ ! -x node_modules/.bin/playwright ] && command -v playwright > /dev/null; then playwright=(playwright); fi

for intento in 1 2 3; do
  if timeout --kill-after=10 "$limite" "${playwright[@]}" install --with-deps chromium; then exit 0; fi
  echo "::warning::Instalar Chromium falló (intento $intento de 3)"
  if [ "$intento" = 3 ]; then break; fi
  # timeout no puede matar al apt-get que Playwright lanza con sudo: sin esto sigue vivo, con el candado de dpkg, y los
  # intentos que quedan fallan al momento.
  sudo pkill -9 -x 'apt-get|dpkg' || true
  sudo dpkg --configure -a || true
  sleep "$pausa"
done
echo "::error::No se pudo instalar Chromium en tres intentos"
exit 1
