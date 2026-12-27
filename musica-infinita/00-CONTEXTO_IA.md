# Contexto para otra IA: musica-infinita/

Carpeta de un monorepo (`lol-protocol/php`). Lee antes `CLAUDE.md` de la raíz del repositorio: manda sobre este archivo. La persona escribe en español: responde y documenta en español.

## Qué es
Aplicación web estática que compone música infinita a partir de MIDI analizados, con síntesis propia en Web Audio, diez visualizaciones y exportación a FLAC, WAV y MIDI. Sin servidor, sin dependencias de ejecución, sin cuentas. Lo que cargan las personas (MIDI, SoundFont) vive en su navegador y nunca se sube al repositorio (`.gitignore`).

## Stack y reglas
- JavaScript clásico, sin bundler ni módulos ES. ESLint con `sourceType: 'script'` (`eslint.config.cjs`).
- Cada archivo de `js/` es una IIFE `(function (raiz) {…})(globalThis)`. Exporta un objeto `API`: con `module.exports` en Node y como `raiz.<Nombre>` en el navegador.
- Entre archivos se importa con `enNode ? require('./x.js') : raiz.X`. El orden de los `<script>` de `index.html` es el orden de dependencias: si agregas un archivo, agrega su etiqueta antes de quien lo use.
- Estilo: 2 espacios, comentarios en español, alias corto `T` para `Teoria`.
- Sin dependencias propias. ffmpeg es opcional (prueba del FLAC y de SoundFont 3).

## Arquitectura (`js/`)
- Común: `comun.js` (`acotar`, `aBytes`, `copiaBuffer`, `esClaveDePista`, `leerArchivo`, `limpiarTexto`, `golpeEquivalente` y `CANAL_BATERIA`; va primero en `index.html`) y `dom.js` (las opciones de los desplegables). Errores de entrada: los puntos públicos lanzan `TypeError` con mensaje claro.
- Música: `teoria.js` (notas, escalas), `analisis.js` (MIDI a frases, acordes y tonalidad), `midi.js` (leer y escribir MIDI).
- Compositor: `generador.js` (clase `Generador`: estado, configuración, avance en el tiempo y API pública). Sus métodos están en `generador-secciones.js`, `generador-frases.js`, `generador-melodia.js`, `generador-variacion.js` y `generador-arreglo.js` (cada uno exporta `{ metodos }`, que `generador.js` enchufa al prototipo), y las cadenas de Markov en `generador-modelo.js`. Datos y piezas: `azar.js` (semilla), `estilos.js`, `baterias.js`, `progresiones.js`, `patrones.js` y `voces.js`. `VERSION` sube cuando una misma semilla pasa a sonar distinta.
- Sonido: `sintetizador.js`, `sf2.js` (SoundFont), `dsp.js` (mezcla, reverb, nivelador), `planificador.js`, `flac.js`, `exportar.js`.
- Interfaz: `app.js` (arranque y `window.MusicaInfinita` para las pruebas) y `app-estado.js`, `app-biblioteca.js`, `app-lista.js`, `app-soundfont.js`, `app-info.js`, `app-sonido.js`, `app-ajustes.js`, `app-pantalla.js`, `app-gestos.js` y `app-interfaz.js` (comparten el espacio `window.AppMusica`: cada módulo deja ahí sus funciones y las llama como `AppMusica.nombre(...)`); `visualizador.js` (la clase) con el dibujo en `visual-analizador.js`, `visual-notas.js`, `visual-radial.js`, `visual-3d.js`, `visual-milkdrop.js`, `visual-shaders.js` y `visual-milkdrop-gl.js` (cada uno exporta `{ metodos }`), y `visual-puro.js` (diez visualizaciones), `panel-visual.js`, `panel-sesiones.js`, `sesiones.js`, `almacen.js` (guardado en el navegador), `ejemplos.js` (melodías de dominio público).

## Decisiones a respetar
- Determinismo: misma semilla, misma música. No uses `Math.random()` en el compositor: usa el azar de `azar.js`.
- API pública del generador estable (`VERSION, Generador, ESTILOS, crearAzar, semillaDeTexto, entrenar, conducir, eventosDeMidi, GRADO_MIN, GRADO_MAX`).
- No borres código sin uso: márcalo `@deprecated`. No renombres archivos en masa.
- Accesibilidad: axe sin violaciones; el contraste sobre el lienzo se revisa a mano.

## Comandos (desde `musica-infinita/`)
- Pruebas: `node --test --experimental-test-coverage --test-coverage-include='js/**' --test-coverage-lines=90 --test-coverage-branches=80 --test-coverage-functions=90 'pruebas/*.test.js'`
- Lint: `npm install --no-save --no-package-lock eslint@10.15.0 @eslint/js@10.0.1` y `npx eslint .`
- Navegador (Chromium con Playwright): `NODE_PATH="$(npm root -g)" node pruebas/navegador.js`, y `navegador-danado.js`, `mezcla.js`, `accesibilidad.js` (esta pide `axe-core@4.14.1`).
- Ojo: `npm install --no-save axe-core` quita los paquetes de ESLint; reinstálalos antes de `npx eslint .`.

## Despliegue
`despliegue/desplegar-vps.sh <destino> [--aplicar]` publica solo `index.html`, `css/*.css` y `js/*.js`; si agregas un archivo que la app necesite fuera de esos, súmalo a `_publicables`.

## CI
`.github/workflows/pruebas-musica-infinita.yml`: Node (con cobertura), ESLint, Chromium, accesibilidad y mezcla. Solo corre si cambia esta carpeta. Los PR van en borrador, y la sesión que los abre los fusiona cuando están en verde (ver `CLAUDE.md`).
