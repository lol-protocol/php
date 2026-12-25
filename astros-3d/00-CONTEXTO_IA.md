# Contexto para otra IA · astros-3d

Proyecto dentro del monorepo `lol-protocol/php` (reglas del repo en `CLAUDE.md` de la raíz). Escribe y documenta en español.

## Qué es

Visor WebGL2 de 52 astros: 12 planetas (con 4 enanos), 21 lunas y 19 soles. Cada uno se dibuja con una textura procedural y su ficha de características. Solo referencia visual y astronómica: no hace lecturas astrológicas.

## Stack

- JavaScript sin dependencias ni empaquetador; se abre desde disco (`file://`), así que **no hay módulos ES**.
- Cada archivo es un IIFE. Los puros exportan con `module.exports` en Node y con un global en el navegador (`AstrosTexturas`, `AstrosVisor.<modulo>`, etc.).
- `index.html` carga un `<script>` por archivo, **en orden de dependencias**. Si añades un archivo, añade su etiqueta.
- Node 22 solo para pruebas y para el generador. Playwright y axe-core solo para la prueba de navegador.

## Arquitectura

- `datos/estatico/astros.json`: la fuente de verdad.
- `datos/estatico/nombres.json`: los nombres en 30 idiomas, de Wikidata (`herramientas/nombres-wikidata.js` los baja; `herramientas/nombres/limpiar.js` los limpia).
- `herramientas/generar.js` (piezas en `herramientas/generar/`): genera `datos/generado/astros.js` y `datos/generado/nombres.js` (para el visor) y `datos/generado/caracteristicas.md`. No se editan a mano.
- `js/nucleo/`: lógica pura probada en Node (cámara, caché LRU, ajustes, sombras de anillos, sentido de giro).
- `js/texturas.js` (fachada) y `js/texturas/`: ruido, color, formas, relieve, color por tipo (`tipos.js`) y recorrido (`generar.js`).
- `js/visor.js` (entrada) y `js/visor/`: matrices, geometría, shaders, GPU, recursos, astros en GPU, pasos de dibujo, entrada y ficha.
- `css/visor.css`, `pruebas/js/` (Node) y `pruebas/navegador/` (Chromium).

## Decisiones que no se cambian sin preguntar

- Todos los astros se dibujan con radio 1 y giran igual: no está a escala; los valores reales van en la ficha.
- El relieve de cráteres es plano a propósito (tripofobia): ver el README.
- El astro empieza quieto; la velocidad se limita a un rango lento.
- No se borra código sin uso: se marca `@deprecated`.
- Un PR por carpeta; los PR van en borrador y cada sesión fusiona los suyos en verde (ver el `CLAUDE.md` raíz).

## Comandos

```
node --test 'pruebas/js/*.test.js'
node herramientas/generar.js --comprobar
NODE_PATH=$(npm root -g) node pruebas/navegador/visor.js
```

La prueba de navegador usa WebGL por software y no compara píxeles exactos. Sus fallos en la CI pueden venir de las tipografías del runner: mide con varias.
