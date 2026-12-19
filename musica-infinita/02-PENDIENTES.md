# Pendientes de musica-infinita/

Prioridad: 🔴 alta · 🟡 media · 🟢 baja.

## 🟡 Terminar de partir archivos grandes (solo por dentro)
Medidas con la rama `master`. Hay que partirlos donde tenga sentido, sin mover ni renombrar lo existente, y con las pruebas en verde antes y después.

| Archivo | Líneas |
|---|---|
| `js/visual-puro.js` | 438 |
| `js/midi.js` | 408 |
| `js/dsp.js` | 368 |
| `js/analisis.js` | 362 |

- 🟢 `visualizador.js` (#950), `app.js` (#953), `sesiones.js` (#1050), `panel-sesiones.js` (#1086) `flac.js`, `sf2.js` y `sintetizador.js` ya se partieron en módulos. Siguen sobre 100 líneas `sintetizador-interno.js` (283; `tocarInterno` sola tiene unas 205), `sintetizador-sf.js` (200), `sf2-lectura.js` (220), `flac-codificador.js` (228), `sesiones-archivo.js` (200), `sesiones-saneado.js` (177), `panel-sesiones-listas.js` (147) y otros de los nuevos. Los módulos nuevos que siguen sobre 100 líneas: `app-sonido.js` (254), `app-biblioteca.js` (236), `app-interfaz.js` (199, con `iniciarInterfaz` de unas 170), `app-ajustes.js` (130) y seis de `visual-*.js` (110 a 150).
- 🟢 La clase `Generador` ya se repartió en módulos de métodos (#932), pero `secciones.js`, `frases.js`, `melodia.js` y `arreglo.js` (144 a 154 líneas) siguen sobre 100: partirlos exige tocar la lógica de métodos largos.

## 🟡 Despliegue
- 🟡 `despliegue/desplegar-vps.sh` no se probó contra un VPS real: no sé el servidor ni la ruta. Prueba primero la simulación (sin argumentos) en el servidor.
- 🟢 Falta decidir si `vps-setup/` debe servir esta carpeta; hoy no la menciona.

## 🟢 Contraste
- axe marca «por revisar» el contraste sobre el lienzo (1 aviso por pantalla). Es manual: nunca se ha resuelto con una regla automática.

## 🟢 Carpetas de datos
- Se pidió una mejor separación en carpetas (datos estáticos, dinámicos, código). Quedó fuera a propósito («solo por dentro»): mover archivos cambia las rutas de `index.html`, de las pruebas y del workflow.
