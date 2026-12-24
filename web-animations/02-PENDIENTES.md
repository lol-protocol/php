# Pendientes de web-animations/

Prioridad: 🔴 alta · 🟡 media · 🟢 baja.

## 🟡 Despliegue
- 🟡 `despliegue/desplegar-vps.sh` no se probó contra un VPS real: no sé el servidor ni la ruta.
  Prueba primero la simulación (sin argumentos) en el servidor.
- 🟡 Falta publicarla con `vps-setup/`, igual que `astros-3d/` y `efemerides/` (decidido; ya se puede, porque el
  PR que publica esas dos está fusionado). Va en un PR aparte.
- 🟢 Si se desplegó antes del 24 dic 2026, borrar del servidor los `*.respaldo-*.tar.gz` junto a la carpeta.

## 🟢 Navegadores
- 🟢 Las pruebas usan solo Chromium: falta mirar las 36 en Firefox (el habitual de Ubuntu) y en Safari.

## 🟢 Cobertura de pruebas
`animacion-{ac,af,ag,k,m}.js` tienen lógica propia sin una prueba específica: solo se comprueba que abren,
se mueven, se pausan y caben en la pantalla.
