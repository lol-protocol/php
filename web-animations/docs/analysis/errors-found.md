# Errores encontrados y su estado

Dos revisiones del código de las animaciones y de `common.js`, verificadas contra el código actual y abriendo cada
página en Chromium (`npm test` en `web-animations/`, 2026-09-25). **Ninguno de los de estas dos revisiones sigue abierto** (los siguientes están en `../../01-CAMBIOS.md`): cada uno quedó arreglado,
no era un error, o describía un archivo que ninguna página cargaba y se movió a `_Garbage/`.

## Revisión de la refactorización DRY (fase 2)

| # | Hallazgo | Estado |
|---|---|---|
| 1, 8 | `ParticleEmitterToggle`: el ciclo de vida de pausa y reanudación dejaba el intervalo sin limpiar | Arreglado: `pause()`/`resume()` detienen y reanudan el emisor |
| 2, 3 | `animacion-b.js` y `animacion-ah.js`: el contenedor puede ser `null` | Arreglado: null check del contenedor |
| 4 | `Ball.update()` sin gravedad | Arreglado: aplica `Physics.gravity`. Además los rebotes reflejan la posición en vez de recortarla: con gravedad, el recorte perdía ~2,5 % de energía cada 5 s y las bolas terminaban quietas |
| 5 | `AnimationManager`: podía arrancar varios bucles | Arreglado: guarda `isStarted` en `AnimationManager.start()` |
| 6, 7 | `createAnimatedElements` y `SVGPatterns.createRadialWeb` sin validar | Arreglado: ambos validan su contenedor |
| 9 | Orden del constructor de `Particle` en `animacion-g.js` | No era un error: el constructor no usa `this` antes de `super()` |

Aparte, el smoke test encontró un bug que esta revisión no tenía: 7 animaciones (`ah`, `aj`, `b`, `e`, `f`, `g`, `w`)
abortaban al cargar porque `super([], true)` ejecutaba `querySelectorAll([])`. Arreglado en `AnimationToggle`.

## Revisión exhaustiva (18 hallazgos más)

| # | Hallazgo | Estado |
|---|---|---|
| 1, 5, 6 | `animacion-aj.js`, `-k.js` y `-ae.js`: contenedor o SVG sin validar | Arreglado: null check del contenedor o del SVG |
| 2–4, 7–10, 12–15 | Botón, cubo, anillos o tinta sin null check, y `toggleAnimation` propio en `animacion-{d,l,o,q}.js` | Sin efecto: describen archivos que ningún HTML cargaba (esas páginas usaban un `<script>` inline con `AnimationToggle`; hoy es un `.js` propio, nuevo). Movidos a `_Garbage/` |
| 11, 16, 18 | `animacion-aj.js`: `HourglassToggle` propio, con un intervalo global sin limpiar y la lógica del botón duplicada | Arreglado: hoy usa `ParticleEmitterToggle`, de `common.js` |
| 17 | `animacion-b.js`: el listener de `resize` no se quita | No es una fuga: vive lo mismo que la página |

Lo que queda como regla: cada animación toma sus elementos con `requireElement(selector)` (avisa en la consola si falta) y usa
`AnimationToggle` en vez de un alternador propio; ver [`../guides/modules.md`](../guides/modules.md).
`tests/smoke.mjs` abre cada página y falla si alguna da error al cargar, y `tests/animation-motion.mjs` si no se ve nada moverse.
