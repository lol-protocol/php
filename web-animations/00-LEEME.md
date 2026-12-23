# 🎬 Web animations: guía corta

Galería de 36 animaciones de demostración en HTML, CSS y JS puro. No tiene servidor, ni cuentas, ni base
de datos: son archivos estáticos. Lo que ves en el navegador es todo lo que hay.

## 💻 Probarla en tu PC (Windows)

1. Descarga o clona el repositorio `lol-protocol/php`.
2. Abre la carpeta `web-animations/src/animations/`.
3. Haz doble clic en `index.html` (Chrome, Edge o Firefox): ahí está la galería completa.
4. Cada animación también se puede abrir suelta, por ejemplo `animacion-a.html`.

## 🚀 Subirla a un VPS

Como es estática, basta con servir la carpeta con cualquier servidor web. El script
`despliegue/desplegar-vps.sh` copia la carpeta a un destino que tú le indiques.

⚠️ No encontré en el proyecto ni un paso de despliegue ya definido ni una URL pública para esta
galería (a diferencia de otros proyectos del repo, no tiene su propia entrada en `vps-setup/`): el
script de abajo es genérico y sirve para cualquier destino, pero la ruta real en tu servidor la
tienes que decidir tú.

Datos que **no tengo** y debes poner tú:

- Servidor y usuario: `<<COMPLETAR_USUARIO_VPS>>@<<COMPLETAR_HOST_VPS>>`
- Carpeta destino en el servidor: `<<COMPLETAR_RUTA_DESTINO>>`

Pasos (desde PowerShell con OpenSSH, o desde WSL / Git Bash):

1. Copia la carpeta al VPS, por ejemplo con `scp -r web-animations usuario@host:/tmp/web-animations`.
2. Entra al VPS: `ssh usuario@host`.
3. Simula primero (no cambia nada): `bash /tmp/web-animations/despliegue/desplegar-vps.sh /var/www/animaciones`.
4. Si todo se ve bien, aplica: `bash /tmp/web-animations/despliegue/desplegar-vps.sh /var/www/animaciones --aplicar`.

(`/var/www/animaciones` es solo un ejemplo: usa tu carpeta real.)

El script hace un respaldo del destino antes de copiar y nunca borra archivos que ya estén ahí. No copia pruebas, notas
internas ni `_Garbage/`. Sin argumentos simula con esa ruta de ejemplo.

## 🧪 Pruebas

Desde la carpeta `web-animations`: `npm ci && npm test` (necesita el Chromium de Playwright; en
contenedores en la nube, `CHROMIUM=/ruta/al/chromium npm test`). El detalle está en `README.md` y en
`00-CONTEXTO_IA.md`.

## 📚 Más

- `README.md`: estructura, cómo agregar una animación nueva y el detalle de cada chequeo.
- `docs/guides/dry-guide.md` y `docs/guides/modules.md`: la arquitectura compartida.
- `docs/testing/`: guías de las suites manuales, de accesibilidad y de rendimiento.
- `02-PENDIENTES.md`: lo que queda por hacer.
