# _Garbage

Archivos obsoletos que ninguna página carga. Se conservan en vez de
borrarse por si sirven de referencia, pero no deben volver a usarse ni
enlazarse.

| Archivo | Por qué está acá |
|---|---|
| `web-animations.html` | Versión original con todas las animaciones en un solo archivo, antes de separarlas en `src/animations/`. |
| `update_js.sh` | Script de migración de un solo uso que convirtió varias animaciones a `AnimationToggle`. Ya se ejecutó. |
| `animacion-c.js` | Vacío. El `animacion-c.js` que carga hoy `animacion-c.html` es otro, en `src/animations/`. |
| `animacion-d.js`, `animacion-l.js`, `animacion-o.js`, `animacion-q.js` | Versiones viejas con una función `toggleAnimation()` propia. Ningún HTML cargó estos archivos; los que se usan hoy, con el mismo nombre, están en `src/animations/`. |
| `gallery.css` | La clase `.hidden` de `src/animations/gallery.css`: ningún elemento de la galería la llevaba (23 dic 2026). |
