# Cambios de esta revisión (errores, nombres y DRY)

Entre paréntesis, líneas sumadas y quitadas. Aparte quedan los `common.*` generados.

## 🐛 Errores
- **Ocho animaciones no dibujaban lo que decían** (+70 −118)
  - F: no se veía el polígono, porque su degradado no existía.
  - AG: eran cuatro puntos; ahora es una doble hélice.
  - U: la aguja de las horas era la más rápida.
  - I, N, V, AB y AF: piezas descentradas o de tamaño equivocado (péndulo, espiral, aguja, engranaje y mandala).
- **El botón «Pausar» casi no se leía** (+3 −3) · 2,73:1 de contraste en 35 páginas; el mínimo es 4,5:1. Ahora tiene
  el mismo fondo oscuro que el panel.
- **Suites manuales que no servían** (+532 −1455, con la limpieza de abajo) · la de rendimiento no terminaba nunca e
  inventaba los FPS simultáneos; la de accesibilidad daba por buenas cosas que no miraba y no tenía botón.
- **Guías con datos inventados** (+209 −910) · tabla de FPS, contrastes y nombres de animaciones que no existen.

## 🏷️ Nombres
- `dashboard-interactive.js` → `gallery-modal.js` (`InteractiveDashboard` → `GalleryModal`).
- `toggles-y-red.mjs` → `common-helpers.mjs`, `dashboard-modal.mjs` → `gallery-modal.mjs`,
  `pause-freezes.mjs` → `animation-motion.mjs`, `modulos.md` → `modules.md`, `errors_found.md` → `errors-found.md`.
- Cada animación se llama igual en la tarjeta, la pestaña, el encabezado y el README.
- Los grupos «Extended» y «Complex» de la galería son «Extendidas» y «Complejas».
- Variables: `delay` → `blockIndex` (E), `COUNT` → `DOMINO_COUNT` (S), `colorArray` → `particleColors` (G).

## ♻️ Repeticiones
- `requireElement()` reemplaza la misma comprobación de cinco líneas en 14 animaciones, y los `@keyframes` copiados
  usan los de `common.css` (+95 −197).
- Las tres suites manuales usan `SuiteBase` (antes, dos), y las pruebas automáticas, `tests/support.mjs` (rutas,
  Chromium e informe).

## 🧪 Pruebas
- `animation-motion.mjs` falla si una animación no se ve moverse (con el código
  anterior falla en F).
- `manual-suites.mjs`, nueva: ejecuta las suites manuales en la CI.
- `gallery-metadata.mjs` exige el mismo nombre en todas partes, no uno parecido.

## 🗄️ Obsoleto
- `@keyframes spin`: hace lo mismo que `rotate`; queda marcado `@deprecated`.
