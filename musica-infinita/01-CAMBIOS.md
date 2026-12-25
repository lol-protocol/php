# Cambios del pulido

Solo se agregaron archivos nuevos; no se tocó ningún archivo existente.

- ✅ D1 · `00-LEEME.md` · guía corta con pasos de Windows al VPS (host, usuario y ruta quedan como `<<COMPLETAR_…>>`).
- ✅ D2 · `00-CONTEXTO_IA.md` · stack, arquitectura de `js/`, decisiones, comandos y CI.
- ✅ D3 · `despliegue/desplegar-vps.sh` · sin argumentos solo explica el uso; con la carpeta destino simula; con `--aplicar` respalda (tar.gz) y copia con `tar`, sin borrar nada del destino. Probado en un directorio temporal y con `shellcheck -S warning`. No probado contra un VPS real.
- ✅ D4 · `02-PENDIENTES.md` · archivos grandes por partir, despliegue sin probar, contraste manual y carpetas de datos.
- ✅ C · sin hallazgos que corregir.

## Actualización posterior

- ✅ C1 · `00-CONTEXTO_IA.md`, `02-PENDIENTES.md` y este archivo · puestos al día con la partición de `visualizador.js` (#950) y de `app.js` (#953).
- 🐞 B1 · `js/midi.js` · una nota que nunca se apagaba se cerraba al final de la pista más larga leída hasta entonces, no al de su propia pista (una nota de una pista que acaba en el tick 10 duraba 960). Ahora cada pista se cierra en su último evento.
- 🐞 B2 · `js/midi.js` · una división SMPTE con 0 ticks por fotograma daba `duracion` Infinity y `inicio` y `dur` NaN; ahora es «División de tiempo inválida», como la división 0. Dos pruebas nuevas en `pruebas/midi.test.js`.
- 🐞 B3 · `js/sintetizador.js` · con una SoundFont, un decaimiento de 0 s (−12000 timecents, el valor por defecto de SF2) dejaba la nota al nivel del pico en vez de bajar al nivel de sostén; igual en la envolvente de modulación (filtro y afinación). Ahora la caída es casi instantánea (`constanteDeCaida`). Prueba nueva en `pruebas/sintetizador.test.js`, con un contexto de audio falso.
- 🐞 B4 · `js/panel-sesiones.js` · `avanzar()` seguía con la reproducción de otra llamada si, mientras arrancaba un elemento, se pulsaba Parar y Tocar (o Tocar dos veces): le ponía los minutos del elemento viejo y le bajaba `ocupado`. Ahora cada llamada atiende su propia reproducción y se suelta si ya no es la actual.
- 🐞 B5 · `js/panel-sesiones.js` · si un elemento no arrancaba (`aplicarConfiguracion` o `tocarMidi` fallaban), la lista quedaba parada en él con un rechazo sin capturar; ahora se salta al siguiente.
- 🐞 B6 · `js/panel-sesiones.js` · borrar la lista que sonaba dejaba escrito su «elemento N de M · quedan…» para siempre. Tres pruebas nuevas en `pruebas/panel-sesiones.test.js`, con un DOM falso.
- ✅ C2 · `js/sintetizador-timbres.js` (nuevo) y `js/sintetizador-interno.js` · los diez timbres sostenidos y sus envolventes salen de `sintetizador-interno.js` (268 → 152 líneas de código) a su propio módulo (128), sin cambiar su lógica; `index.html` lo carga antes. Las pruebas, entre ellas el hash del grafo de audio de cada timbre, dan igual que antes.

## Auditoría (#1475, #1495, #1557)

- 🧩 D · `js/comun.js` · `acotar` (estaba en 3 archivos), `aBytes` (en 2) y `CANAL_BATERIA` (el 9 suelto en 9 archivos) en un solo módulo; 19 recortes `Math.max(lo, Math.min(hi, x))` pasan a `acotar`.
- 🏷️ N · `js/midi-*.js`, `js/sesiones-*.js` · `texto` pasa a `leerAscii` y `limpiarTexto`: eran funciones distintas con el mismo nombre.
- 🛡️ E · `sf2.leer`, `flac.codificar`, `flac.wav`, `analizar`, `importarSesion` · errores con mensaje claro (`TypeError`) en vez de fallos internos.
- 🏷️ N · `js/generador-{modelo,secciones,frases,melodia,variacion,arreglo}.js` · prefijo `generador-` como las demás familias; sus globales pasan a `Generador…`.
- 🐞 T · `pruebas/navegador.js` · la prueba del panel de la MilkDrop fallaba a ratos: con `vis.fijo = false` el visualizador cambiaba solo de ajuste entre elegir y borrar. Ahora lo fija durante el bloque.
- 🧩 D · `js/comun.js` · `limpiarTexto()` (quitar control y `<` `>`, recortar, nombre por omisión) estaba escrita dos veces (sesiones y ajustes de la MilkDrop); queda una sola, con su prueba (#1556). También: el hash del grafo de audio de las pruebas pasa a `pruebas/ayudas/audio-falso.js`.
- 🗃️ `@deprecated` (sin borrar) · `acordeEn()`, `mezclar()` y los campos `confianzaTonalidad` y `duracionPulsos` del análisis: la aplicación no los usa (#1556).
- 🧩 D · `js/sf2-regiones.js`, `js/visualizador.js` y `js/visual-*.js`, `js/app-sonido.js` · `regiones()` (102 líneas) en seis funciones con nombre y una tabla `LIMITES`; `lienzo()` en vez de tres líneas repetidas en 10 funciones de dibujo; `dejarModoMidi()` (#1676).
- 🧩 D · `js/sesiones-archivo.js` y `js/analisis-cancion.js` · `importarSesion` y `analizarCon` en piezas (`abrirSesion`, `validosUnicos`, `leerCanciones`, `elegirMelodia`, `melodiaCuantizada`) (#1680).
- 🧩 D · `js/generador-secciones.js` y `js/sintetizador.js` · `nuevaSeccion` y el constructor del `Motor` en piezas (`elegirTonalidad`, `armarSalida`, `armarReverb`, `armarEco`…), con la misma salida: huella idéntica sobre 390 generaciones y sobre el grafo de audio completo (#1714).
- 🧩 D · `js/panel-sesiones-listas.js`, `js/panel-sesiones-reproductor.js` y `js/exportar-archivo.js` · `montar` de las listas (132 líneas) en `llenarOpciones`, `pintarControles`, `filaItem` y dos funciones de cableado, con una prueba nueva del panel y un hash de su registro; `avanzar()` sin su `tocarElemento` ni `terminarLista`; `exportarAudio` (119 líneas) en `renderizarTramo`, `entregarTramo` y `abrirSalida`, con el mismo audio, byte a byte, antes y después (#1742).
- 🧩 D · `js/flac-codificador.js` · `CodificadorFlac.prototype.vaciar` en `muestrasCrudas`, `elegirAsignacion` y `escribirCabeceraTrama`; huella idéntica sobre 162 archivos FLAC (#1747).

