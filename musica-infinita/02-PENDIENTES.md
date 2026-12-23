# Pendientes de musica-infinita/

Prioridad: 🔴 alta · 🟡 media · 🟢 baja.

## 🟡 Terminar de partir archivos grandes (solo por dentro)
Los doce archivos que superaban las 300 líneas (`generador.js`, `visualizador.js`, `app.js`, `sesiones.js`, `panel-sesiones.js`, `flac.js`, `sf2.js`, `sintetizador.js`, `visual-puro.js`, `midi.js`, `dsp.js` y `analisis.js`) ya se partieron en módulos por tema, sin mover ni renombrar lo existente y con las pruebas en verde antes y después.

Siguen sobre 100 líneas, con las medidas de `master`: `sintetizador-interno.js` (309), `visualizador.js` (263), `app-sonido.js` (254), `sf2-lectura.js` (241), `app-biblioteca.js` (236), `flac-codificador.js` (228), `sintetizador-sf.js` (215), `sesiones-archivo.js` (200), `app-interfaz.js` (199), `ejemplos.js` (188), `midi-lectura.js` (180), `sesiones-saneado.js` (177), `dsp-instrumentos.js` (174), `estilos.js` (172), `visual-puro-ajustes.js` (170), `sf2-moduladores.js` (168), `arreglo.js` (168), `generador.js` (160), `dsp-sintesis.js` (160), `sf2-regiones.js` (155), `frases.js` (154), `panel-sesiones-listas.js` (147), `visual-milkdrop-gl.js` (146), `teoria-escalas.js` (144), `secciones.js` (144), `melodia.js` (144), `visual-analizador.js` (137), `flac-hash.js` (136), `exportar-archivo.js` (135), `visual-notas.js` (131), `flac-lpc.js` (131), `app-ajustes.js` (130), `sintetizador.js` (126), `analisis-cancion.js` (124), `sesiones-listas.js` (123), `visual-radial.js` (122), `voces.js` (121), `analisis-frases.js` (121), `midi-escritura.js` (119), `visual-milkdrop.js` (112), `teoria-acordes.js` (112), `visual-3d.js` (111), `exportar-grabacion.js` (111), `almacen-local.js` (110), `flac-subtrama.js` (109), `sintetizador-canales.js` (108), `sf2-generadores.js` (108), `sesiones-historial.js` (107), `panel-sesiones.js` (106), `panel-sesiones-reproductor.js` (106), `visual-puro-forma3d.js` (104), `flac-rice.js` (104), `app-pantalla.js` (101).

- 🟢 Los más grandes son métodos sueltos muy largos (`tocarInterno`, `leerBytes`, `iniciarInterfaz`, `tocarSf`, `CodificadorFlac`): partirlos exige tocar su lógica, no solo moverla.
- 🟡 Los módulos de métodos del generador (`secciones`, `frases`, `melodia`, `variacion`, `arreglo`, `modelo`) no llevan el prefijo `generador-` que sí usan las demás familias (`flac-*`, `sf2-*`…): renombrarlos con sus globales, `index.html` y pruebas, en un PR aparte.
- 🟢 Los de `generador` (`secciones`, `frases`, `melodia`, `arreglo`, `variacion`) y `visual-*` quedan por la misma razón.

## 🟡 Despliegue
- 🟡 `despliegue/desplegar-vps.sh` no se probó contra un VPS real: no sé el servidor ni la ruta. Prueba primero la simulación (sin argumentos) en el servidor.
- 🟢 Falta decidir si `vps-setup/` debe servir esta carpeta; hoy no la menciona.

## 🟢 Contraste
- axe marca «por revisar» el contraste sobre el lienzo (1 aviso por pantalla). Es manual: nunca se ha resuelto con una regla automática.

## 🟢 Carpetas de datos
- Se pidió una mejor separación en carpetas (datos estáticos, dinámicos, código). Quedó fuera a propósito («solo por dentro»): mover archivos cambia las rutas de `index.html`, de las pruebas y del workflow.
