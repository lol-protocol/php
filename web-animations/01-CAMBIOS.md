# Cambios: revisión visual, contraste y pruebas de cada escena

Entre paréntesis, líneas sumadas y quitadas. Aparte quedan los `common.*` generados.

## 🐛 Animaciones que no hacían lo que decían (+374 −376)
- **C** · la página 1 no se veía nunca y la 2 salía en espejo.
- **D y H** · el cubo y la hoja pasaban por encima del título; el cubo, también del botón.
- **F** · cambiaba de forma de golpe; ahora pasa de una a otra poco a poco.
- **J** · la bola atravesaba las paredes; ahora recorre los pasillos.
- **N** · eran círculos; ahora es una espiral.
- **S** · las fichas giraban en el aire; ahora caen sobre su canto y se apoyan en la siguiente.
- **T y AB** · ruedas sin dientes que no se tocaban; ahora encajan y cada una mueve a la siguiente.
- **V** · el oeste decía «W»; ahora «O».
- **W y AI** · las ondas y los hilos casi no se distinguían del fondo.
- **X** · no había ramas; ahora cada rayo se divide y crece.
- **Y** · los hexágonos quedaban desordenados; ahora forman un panal.
- **AA** · los rayos no tocaban el prisma, y en un teléfono no se veían; ahora entra uno blanco y salen seis colores.
- **AD** · no había reflejos; ahora hay siete dentro de cada espejo.
- **AE** · a veces quedaba un nodo suelto, porque las conexiones son al azar; ahora cada uno se une al siguiente.
- **AJ** · la arena desaparecía en el aire; ahora se acumula abajo, y al vaciarse el reloj se da la vuelta.
- **En un teléfono** · 16 escenas se cortaban; ahora caben desde 320 px (`--scene-size`).

## 🎨 Contraste (+21 −24)
- El azul violeta `#667eea` pasa a `#4f63d2` en la galería y en las 36 páginas: el texto blanco sube de 3,66:1 a 5,19:1.
  Filtros y buscador llevan fondo oscuro, y las insignias de dificultad, tonos más oscuros. Todos los textos de la
  galería y del modal llegan a 4,5:1.

## 🧩 Compartido (+46 −1)
- `src/helpers/common/gears.js`: los engranajes de T y AB.

## 🧪 Pruebas (+258 −10)
- `scene-geometry.mjs` y `scene-behaviour.mjs`, nuevas: fallan con el código anterior en cada caso de arriba que se
  puede medir.
- La suite de accesibilidad mide también el modal y la opacidad, y un contraste bajo ya no es un aviso sino un fallo.

# Cambios: se adaptan a quien las mira

## 🐛 Errores
- **C1 · Pantallas bajas** · con el teléfono en horizontal, el título o el botón de ocho animaciones (E, F, J, K, M, N,
  T, V) quedaba fuera y no se podía desplazar; J, también en vertical a 320 px. Ahora se desplaza.
- **C2 · «Reducir movimiento»** · B, G, S, AH y AJ seguían moviéndose y F cambiaba de forma. Ahora las 36 empiezan
  quietas y se mueven al pulsar «Reanudar».
- **C3 · Velocidad según la pantalla** · B y G iban al doble a 120 Hz. Ahora avanzan según el reloj.
- **C4 · Modal** · al cerrarlo y reabrirlo en menos de 300 ms, Escape no cerraba el nuevo.
- **C5 · F** · el hexágono tenía 7 vértices.
- **C6 · Despliegue** · copiaba `_Garbage/`, las notas internas y dos carpetas de `docs/`. `README.md` y `docs/guides/`
  se siguen copiando porque el pie de la galería los enlaza.
- **C7 · Despliegue** · sin argumentos daba error; ahora simula. `--aplicar` sin carpeta da error.

## 🧪 Pruebas
- `adapts-to-viewer.mjs`, nueva (C1, C2 y C3), y un caso más en `gallery-modal.mjs` (C4). Las dos fallan con el código
  anterior.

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
