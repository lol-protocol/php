# 🎵 Música infinita: guía corta

Una página web que compone música sin parar con tus MIDI. No tiene servidor, ni cuentas, ni base de datos: son archivos estáticos (HTML, CSS y JS). Lo que cargas se queda en tu navegador.

## 💻 Probarla en tu PC (Windows)

1. Descarga o clona el repositorio `lol-protocol/php`.
2. Abre la carpeta `musica-infinita`.
3. Haz doble clic en `index.html` (Chrome, Edge o Firefox).
4. Pulsa **Empezar**. Para usar tus MIDI: botón **☰** → «Cargar MIDI».

## 🚀 Subirla a un VPS

Como es estática, basta con servir la carpeta con cualquier servidor web. El script `despliegue/desplegar-vps.sh` copia la carpeta a un destino que tú le indiques.

Datos que **no tengo** y debes poner tú:

- Servidor y usuario: `<<COMPLETAR_USUARIO_VPS>>@<<COMPLETAR_HOST_VPS>>`
- Carpeta destino en el servidor: `<<COMPLETAR_RUTA_DESTINO>>`

Pasos, desde PowerShell con OpenSSH (o WSL / Git Bash), **parado dentro de la carpeta `musica-infinita`**:

1. Deja vacía una carpeta temporal en el VPS: `ssh usuario@host "rm -rf /tmp/musica-infinita && mkdir /tmp/musica-infinita"`.
2. Copia solo lo necesario (así tus MIDI no viajan): `scp -r index.html css js despliegue usuario@host:/tmp/musica-infinita/`.
3. Entra al VPS: `ssh usuario@host`.
4. Simula primero (no cambia nada): `bash /tmp/musica-infinita/despliegue/desplegar-vps.sh /var/www/musica`.
5. Si todo se ve bien, aplica: `bash /tmp/musica-infinita/despliegue/desplegar-vps.sh /var/www/musica --aplicar`.

(`/var/www/musica` es solo un ejemplo: usa tu carpeta real. Si es de `root`, antepón `sudo`; los respaldos irán entonces a la carpeta personal que use `sudo`.)

El script publica solo `index.html`, `css/*.css` y `js/*.js`. Antes respalda el destino en `~/respaldos` (cambia la carpeta con `RESPALDOS=/otra/ruta`) y nunca borra archivos que ya estén ahí.

⚠️ Si ya desplegaste con la versión anterior del script, mira si en el destino quedaron archivos personales (MIDI, `.wav`, `.json` de sesión) o las notas `00-*.md`, y bórralos a mano. También pudo dejar respaldos `*.respaldo-*.tar.gz` junto al destino.

## 🧪 Pruebas

Desde la carpeta `musica-infinita`: `node --test 'pruebas/*.test.js'` y, para ESLint, `npm install --no-save --no-package-lock eslint@10.15.0 @eslint/js@10.0.1` seguido de `npx eslint .`. El detalle está en `README.md` y en `00-CONTEXTO_IA.md`.

## 📚 Más

- `README.md`: qué hace y cómo se usa.
- `docs/GUIA-MIDI.md`: cómo preparar un MIDI.
- `docs/AJUSTAR-EL-SONIDO.md`: ajustes del sonido.
- `02-PENDIENTES.md`: lo que queda por hacer.
