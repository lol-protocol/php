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

🌐 Si tu servidor se montó con `vps-setup/`, basta con `./remote-run.sh 05_B-deploy-paginas-astros.sh tudominio.com`:
la galería queda en `/web-animations/`. En cualquier otro servidor, usa el script de abajo; la ruta la decides tú.

Datos que **no tengo** y debes poner tú:

- Servidor y usuario: `<<COMPLETAR_USUARIO_VPS>>@<<COMPLETAR_HOST_VPS>>`
- Carpeta destino en el servidor: `<<COMPLETAR_RUTA_DESTINO>>`

Pasos (desde PowerShell con OpenSSH, o desde WSL / Git Bash):

1. Borra la copia anterior y copia la carpeta al VPS: `ssh usuario@host 'rm -rf /tmp/web-animations'` y
   `scp -r web-animations usuario@host:/tmp/web-animations`. Si la carpeta temporal ya existe, `scp -r` mete la
   nueva dentro y se desplegaría la versión vieja.
2. Entra al VPS: `ssh usuario@host`.
3. Simula primero (no cambia nada): `bash /tmp/web-animations/despliegue/desplegar-vps.sh /var/www/animaciones`.
4. Si todo se ve bien, aplica (`/var/www` pide `sudo`):
   `sudo RESPALDOS="$HOME/respaldos-web-animations" bash /tmp/web-animations/despliegue/desplegar-vps.sh /var/www/animaciones --aplicar`.

(`/var/www/animaciones` es solo un ejemplo: usa tu carpeta real.)

5. Abre en el navegador la dirección de esa carpeta: te lleva sola a la galería (`src/animations/`).

📦 Antes de copiar, el script guarda un respaldo en `~/respaldos-web-animations` (cámbialo con
`RESPALDOS=/otra/carpeta`). Nunca borra archivos del destino, no copia pruebas, notas internas ni
`_Garbage/`, y sin argumentos solo simula.

🔒 Si un despliegue anterior dejó la carpeta sin permiso de lectura (error 403): `sudo chmod -R a+rX <carpeta>`.

⚠️ Si ya lo habías desplegado con la versión anterior, borra del servidor los `*.respaldo-*.tar.gz` que
quedaron junto a la carpeta de destino: podrían descargarse desde la web.

## 🧪 Pruebas

Desde la carpeta `web-animations`, con Node 22 o más (el de `apt` en Ubuntu 24.04 es el 18):
`npm ci && npx playwright install --with-deps chromium && npm test` (el segundo comando baja Chromium y pide `sudo`; en
contenedores en la nube, `CHROMIUM=/ruta/al/chromium npm test`). El detalle está en `README.md` y en
`00-CONTEXTO_IA.md`.

## 📚 Más

- `README.md`: estructura, cómo agregar una animación nueva y el detalle de cada chequeo.
- `docs/guides/dry-guide.md` y `docs/guides/modules.md`: la arquitectura compartida.
- `docs/testing/`: guías de las suites manuales, de accesibilidad y de rendimiento.
- `02-PENDIENTES.md`: lo que queda por hacer.
