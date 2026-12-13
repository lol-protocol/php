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

Pasos (desde PowerShell con OpenSSH, o desde WSL / Git Bash):

1. Copia la carpeta al VPS, por ejemplo con `scp -r musica-infinita usuario@host:/tmp/musica-infinita`.
2. Entra al VPS: `ssh usuario@host`.
3. Simula primero (no cambia nada): `bash /tmp/musica-infinita/despliegue/desplegar-vps.sh /var/www/musica`.
4. Si todo se ve bien, aplica: `bash /tmp/musica-infinita/despliegue/desplegar-vps.sh /var/www/musica --aplicar`.

(`/var/www/musica` es solo un ejemplo: usa tu carpeta real.)

El script hace un respaldo del destino antes de copiar y nunca borra archivos que ya estén ahí.

## 🧪 Pruebas

Desde la carpeta `musica-infinita`: `node --test 'pruebas/*.test.js'` y `npx eslint .`. El detalle está en `README.md` y en `00-CONTEXTO_IA.md`.

## 📚 Más

- `README.md`: qué hace y cómo se usa.
- `docs/GUIA-MIDI.md`: cómo preparar un MIDI.
- `docs/AJUSTAR-EL-SONIDO.md`: ajustes del sonido.
- `02-PENDIENTES.md`: lo que queda por hacer.
