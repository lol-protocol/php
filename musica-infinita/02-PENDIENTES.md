# Pendientes de musica-infinita/

Prioridad: 🔴 alta · 🟡 media · 🟢 baja.

## 🟡 Terminar de partir archivos grandes (solo por dentro)
Medidas con la rama `master`. Hay que partirlos donde tenga sentido, sin mover ni renombrar lo existente, y con las pruebas en verde antes y después.

| Archivo | Líneas |
|---|---|
| `js/visualizador.js` | 998 |
| `js/app.js` | 869 |
| `js/flac.js` | 721 |
| `js/sf2.js` | 685 |
| `js/sintetizador.js` | 681 |
| `js/sesiones.js` | 631 |
| `js/panel-sesiones.js` | 476 |
| `js/visual-puro.js` | 438 |
| `js/midi.js` | 408 |
| `js/dsp.js` | 368 |
| `js/analisis.js` | 362 |

- 🟡 `js/generador.js` (clase `Generador`): el PR de partirla en métodos por tema puede estar abierto o ya fusionado; mira `gh api repos/lol-protocol/php/pulls?state=all` antes de empezar. Si se fusionó, actualiza `00-CONTEXTO_IA.md`.
- 🟢 Los módulos que salgan de ahí (`secciones`, `frases`, `melodia`, `arreglo`) siguen sobre 100 líneas: partirlos exige tocar la lógica de métodos largos.

## 🟡 Despliegue
- 🟡 `despliegue/desplegar-vps.sh` no se probó contra un VPS real: no sé el servidor ni la ruta. Prueba primero la simulación (sin argumentos) en el servidor.
- 🟢 Falta decidir si `vps-setup/` debe servir esta carpeta; hoy no la menciona.

## 🟢 Contraste
- axe marca «por revisar» el contraste sobre el lienzo (1 aviso por pantalla). Es manual: nunca se ha resuelto con una regla automática.

## 🟢 Carpetas de datos
- Se pidió una mejor separación en carpetas (datos estáticos, dinámicos, código). Quedó fuera a propósito («solo por dentro»): mover archivos cambia las rutas de `index.html`, de las pruebas y del workflow.
