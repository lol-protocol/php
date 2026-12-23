# Cambios de este pulido

Líneas de código sumadas y quitadas, sin contar los `common.*` generados, las pruebas ni la documentación: +74 −114 en total.

- 🐛 **«Pausar» congela todo** (+12 −2) · en 7 animaciones (E, F, N, S, W, AH, AJ) seguía moviéndose lo que ya
  estaba en pantalla. `AnimationToggle` marca el `<body>` y una regla de `animations.css` detiene también los
  `::before`/`::after` y los elementos creados después. W, AH y AJ borran cada elemento al terminar su animación,
  no con un reloj que seguía corriendo en pausa.
- 🐛 **El botón 📋 copia código que funciona** (+5 −11) · copiaba un HTML sin el contenido de la animación: no servía
  en ninguna de las 36. Ahora copia el mismo `<iframe>` que el modal.
- 🐛 **Enlaces «Ver JS» rotos** (+10 −15) · C, D, L, O y Q no tenían `.js`: su código estaba dentro del HTML.
- 🐛 **Filtros de la galería** (+6 −6) · quedaban dos botones marcados a la vez, y Mecánico y Movimiento (6 animaciones) no
  tenían botón.
- ✨ **Búsqueda sin tildes** (+6 −2) · «brujula» encuentra «Brújula».
- 🐛 **Plantilla `htmlBase`** (+2 −2) · enlazaba `common.css` y `common.js` en una ruta que no existe.
- ♻️ **`ManagerToggle`** (+24 −34) · reemplaza el mismo puente escrito tres veces (B, G y la plantilla).
- ♻️ **Reloj de arena** (+9 −42) · `HourglassToggle` repetía `ParticleEmitterToggle`.
- 🧪 **Dos pruebas nuevas en la CI** · `gallery-controls.mjs` y `pause-freezes.mjs`; las dos fallaban antes del arreglo.
