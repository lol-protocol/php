# Pendientes de web-animations/

Prioridad: 🔴 alta · 🟡 media · 🟢 baja.

## 🟡 Despliegue
- 🟡 `despliegue/desplegar-vps.sh` no se probó contra un VPS real: no sé el servidor ni la ruta.
  Prueba primero la simulación (sin argumentos) en el servidor.
- 🟡 `vps-setup/05_B-deploy-paginas-astros.sh` ya la publica en `/web-animations/`: falta ejecutarlo en el servidor.
- 🟢 Si se desplegó antes del 24 dic 2026, borrar del servidor los `*.respaldo-*.tar.gz` junto a la carpeta.

## 🟢 Navegadores
- 🟢 Las pruebas usan solo Chromium: falta mirar las 36 en Firefox (el habitual de Ubuntu) y en Safari.
- 🟢 AE y AI cambian el radio de sus puntos (`r`) por CSS: confirmar que Safari lo admite.
