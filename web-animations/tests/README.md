# 🧪 Pruebas - Animaciones Web

Cómo correrlas y cómo agregar una: [guía de testing](../docs/testing/test-guide.md).

## 🤖 Automáticas (`npm test`, corren en CI)

| Archivo | Qué comprueba |
|---|---|
| `gallery-metadata.mjs` | Galería, páginas y README llaman igual a cada animación |
| `smoke.mjs` | Las 37 páginas abren sin errores y su botón responde |
| `particles-in-bounds.mjs` | Las partículas de G no salen de la ventana |
| `matrix-rain.mjs` | La lluvia de código de R cae por todo el ancho y sin pisarse |
| `physics-object.mjs` | `PhysicsObject` |
| `common-helpers.mjs` | Los demás helpers de `common.js`: alternadores, red radial, plantillas y `AnimationManager` |
| `gallery-modal.mjs` | El modal de la galería |
| `gallery-controls.mjs` | Filtros, búsqueda, enlaces y código copiado de la galería |
| `animation-motion.mjs` | Las 36 animaciones se ven moverse y «Pausar» las congela enteras |
| `scene-geometry.mjs` | El dibujo es el que dice el nombre: J, N, T, X, Y, AA, AB, AD, AE y AI |
| `scene-behaviour.mjs` | Lo que hacen C, D, E, F, H, S, U, W, AH y AJ, y que las 36 caben en un teléfono |
| `adapts-to-viewer.mjs` | «Reducir movimiento», pantallas bajas y la misma velocidad a cualquier Hz |
| `manual-suites.mjs` | Las suites manuales terminan y no dan fallos |

`support.mjs` tiene lo que comparten: las rutas, abrir Chromium y el informe.

## 🖐️ Manuales (`index.html`)

| Archivo | Qué es |
|---|---|
| `index.html`, `manual-suites.css` | La página con los botones y sus estilos |
| `suite-base.js` | `SuiteBase`: resultados, impresión y exportación |
| `animation-validation.js` | Los archivos existen y se enlazan bien |
| `accessibility-tests.js` | Accesibilidad (WCAG 2.1 AA) |
| `performance-tests.js` | FPS, carga y memoria en este equipo |

⚠️ Sirve la carpeta `web-animations/` entera, no solo `tests/`: las suites leen también `src/`, `data/` y `docs/`.
