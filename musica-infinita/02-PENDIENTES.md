# Pendientes de musica-infinita/

Prioridad: 🔴 alta · 🟡 media · 🟢 baja.

## 🟡 Terminar de partir archivos grandes (solo por dentro)
Los doce archivos que superaban las 300 líneas (`generador.js`, `visualizador.js`, `app.js`, `sesiones.js`, `panel-sesiones.js`, `flac.js`, `sf2.js`, `sintetizador.js`, `visual-puro.js`, `midi.js`, `dsp.js` y `analisis.js`) ya se partieron en módulos por tema, sin mover ni renombrar lo existente y con las pruebas en verde antes y después.

Siguen sobre 100 líneas, con las medidas de `master`: `visualizador.js` (297), `flac-codificador.js` (239), `sf2-lectura.js` (235), `sintetizador-sf.js` (223), `sesiones-archivo.js` (200), `app-sonido.js` (198), `visual-puro-ajustes.js` (194), `ejemplos.js` (188), `sintetizador-interno.js` (181), `dsp-instrumentos.js` (175), `app-interfaz.js` (175), `midi-lectura.js` (174), `sesiones-saneado.js` (173), `estilos.js` (172), `sf2-regiones.js` (169), `generador-arreglo.js` (169), `sf2-moduladores.js` (168), `generador.js` (165), `generador-secciones.js` (160), `dsp-sintesis.js` (160), `visual-milkdrop-gl.js` (159), `generador-frases.js` (155), `exportar-grabacion.js` (153), `app-biblioteca.js` (153), `panel-sesiones-listas.js` (150), `exportar-archivo.js` (148), `sintetizador-timbres.js` (147), `teoria-escalas.js` (144), `generador-melodia.js` (144), `visual-notas.js` (143), `flac-hash.js` (136), `analisis-cancion.js` (136), `sintetizador.js` (133), `app-ajustes.js` (132), `flac-lpc.js` (131), `visual-analizador.js` (130), `analisis-frases.js` (125), `sesiones-listas.js` (124), `panel-sesiones-reproductor.js` (123), `voces.js` (122), `midi-escritura.js` (120), `panel-visual-controles.js` (114), `app-lista.js` (114), `teoria-acordes.js` (112), `visual-radial.js` (111), `sintetizador-canales.js` (110), `flac-rice.js` (110), `flac-subtrama.js` (109), `sf2-generadores.js` (108), `sesiones-historial.js` (107), `panel-sesiones.js` (106), `visual-puro-forma3d.js` (104), `visual-milkdrop.js` (104), `visual-3d.js` (102), `app-pantalla.js` (102).

- 🟢 Ya no queda ninguna función suelta de más de unas 60 líneas: las más largas se partieron comprobando que su salida no cambiaba (una huella idéntica antes y después, con pruebas nuevas cuando hacía falta). Los `montar` y `crear` de los paneles y de la exportación son cierres que guardan sus funciones pequeñas.
- 🟢 Los de `generador` (`generador-frases`, `-melodia`, `-arreglo`, `-variacion`) y `visual-*` quedan por la misma razón.

## 🟡 Despliegue
- 🟡 `despliegue/desplegar-vps.sh` no se probó contra un VPS real: no sé el servidor ni la ruta. Prueba primero la simulación (sin `--aplicar`) en el servidor.
- 🟢 El script no tiene pruebas automáticas: se comprobó a mano en Ubuntu 24.04 (no en 26.04).
- 🟢 Falta decidir si `vps-setup/` debe servir esta carpeta; hoy no la menciona.

## 🟢 Contraste
- axe marca «por revisar» el contraste sobre el lienzo (1 aviso por pantalla). Es manual: nunca se ha resuelto con una regla automática.

## 🟢 Carpetas de datos
- Se pidió una mejor separación en carpetas (datos estáticos, dinámicos, código). Quedó fuera a propósito («solo por dentro»): mover archivos cambia las rutas de `index.html`, de las pruebas y del workflow.

## 🟢 Pruebas de navegador
- La prueba del panel de la MilkDrop falló a ratos en la CI (#1557 la arregló fijando el ajuste). Si vuelve a fallar, mira primero otros pasos con `vis.fijo = false` y esperas fijas (`waitForTimeout`).
