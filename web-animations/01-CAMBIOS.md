# Cambios: despliegue y pasos para Ubuntu

- 🐛 **C1** · `desplegar-vps.sh`: la carpeta de destino tomaba los permisos (y, como root, el dueño) de la de origen.
- 🐛 **C2** · `00-LEEME.md`: copiar a `/var/www` pide `sudo`.
- 🐛 **C3** · `00-LEEME.md`: repetir `scp -r` sin borrar la copia anterior desplegaba la versión vieja.
- 🐛 **C4** · faltaba el comando que baja Chromium (`README.md`, `00-LEEME.md`, `00-CONTEXTO_IA.md`).
- 📝 `02-PENDIENTES.md`: comprobar en Safari el radio de los puntos de AE y AI.

# Cambios: la tela ondea también en Safari

- 🐛 **P** · la tela se animaba con la propiedad `d` de CSS, que Safari no admite: ahora la mueve JavaScript.
- ♻️ El arranque y frenado suave de F y P es `Effects.easeInOut`.

# Cambios: enlace roto en la copia desplegada

- 🐛 El `README.md` publicado enlazaba `tests/README.md`, que no se despliega.

# Cambios: la lluvia de código al cambiar el ancho

- 🐛 **R** · al girar el teléfono o cambiar el ancho de la ventana, las columnas se pisaban o quedaban ralas: ahora se rehacen.

# Cambios: descripciones y código sin uso

- 📝 `manifiesto.tsv`: diez descripciones decían lo que el código ya no hace (la clase `Ball` de B, los 5 s de AH, funciones `@deprecated`).
- ♻️ `PhysicsObject` usa `Physics.applyGravity` en vez de repetirlo.
- 📝 `applyBounce`, `randomPosition` y `.radial-gradient-3d-red`, sin uso, quedan marcados `@deprecated`.

# Cambios: lo que dicen las tarjetas

- 🐛 **AH** · se anunciaba con «brillo intermitente» y «Parpadeo», y las estrellas solo se apagaban: ahora parpadean.
- 📝 **K y L** · técnicas en inglés («Cascade», «Timing», «Scaling») pasan a español.
- 📝 **O** · los `@keyframes` `inkDissole` pasan a llamarse `inkDissolve`.

# Cambios: la galería respeta «reducir movimiento»

- 🐛 Con esa preferencia, las tarjetas y el modal de la galería seguían deslizándose: ahora carga `accessibility.css`, como las animaciones.
- ♻️ `@keyframes fadeOut`, sin uso, queda marcado `@deprecated`.

# Cambios: foco al copiar, pestaña oculta y documentación al día

## 🐛 Errores
- **Galería** · copiar en una página sin la API del portapapeles (un servidor sin HTTPS) dejaba el teclado sin foco.
- **W, AH y AJ** · con la pestaña oculta seguían creando ondas, estrellas y arena que no se borraban hasta volver.
- **Guías** · recomendaban funciones `@deprecated`, un `tabindex` que no conviene y una clase de B que ya no existe.

## ♻️ Repeticiones
- `physics.js` (meter el objeto en sus bordes), `svg-patterns.js` (líneas de la telaraña) y `animacion-b.js` (medir el contenedor).

# Cambios: accesibilidad para lectores de pantalla

## 🐛 Errores (hallados con axe-core)
- **Ventana de detalles** · el cuadro con el código no tenía nombre.
- **Las 36 animaciones** · no tenían contenido principal (`<main>`) ni título de primer nivel.
- **Galería** · el lector de pantalla leía la letra grande de cada tarjeta, que es un adorno.

## 🧪 Pruebas
- `smoke.mjs` y `gallery-modal.mjs` comprueban los tres casos.

# Cambios: notas de publicación

- 📝 La galería ya se publica con `vps-setup/` (#1732): `00-LEEME.md` y `02-PENDIENTES.md` lo dicen.

# Cambios: pruebas de AC, AF, AG, K y M

- 🧪 `scene-behaviour.mjs` comprueba lo que dibuja cada una: estrellas, anillos y puntos, hélice, barras y la ola diagonal.
- 📝 El comentario de `animacion-af.js` decía que los puntos van entre el primer anillo y el segundo; van entre el segundo y el tercero.

# Cambios: búsqueda con espacios, fondo quieto con el modal y más módulos

## 🐛 Errores
- **Galería** · buscar con un espacio antes o después no encontraba nada.
- **Galería** · con la ventana de detalles abierta, la página de atrás se seguía desplazando.
- `animation-motion.mjs` fallaba con la máquina cargada: ahora espera a que la página reaccione.

## 🧩 Módulos
- `focus-trap.js` y `gallery-cards.css` salen del modal y de `gallery.css`; `sequence-toggle.js`, de `toggle-variants.js`.

## ♻️ Repeticiones
- Un solo manejador para los dos tipos de filtro y uno solo para los clics del modal.
- `techniqueTags()` para la tarjeta y el modal; el aviso de «Copiado» va con el portapapeles.
- El degradado de las bolas, escrito seis veces, es `--gradient-ball`.

# Cambios: reanudar continúa, tarjetas clicables y filtros anunciados

## 🐛 Errores
- **E y S** · «Reanudar» empezaba la secuencia de nuevo; ahora sigue donde quedó.
- **Galería** · las tarjetas parecían clicables y no hacían nada; ahora abren su animación.
- **Galería** · los filtros no decían cuál estaba activo a un lector de pantalla (`aria-pressed`).

## 🧩 Modular y ♻️ repeticiones
- La tarjeta sale a `gallery-card-template.js`.
- La galería toma sus colores de `tokens.css` y las cifras de los filtros, del catálogo.

# Cambios: más módulos, plantillas con las piezas comunes y una prueba inestable

## 🐛 Errores
- `adapts-to-viewer.mjs` fallaba con la máquina cargada: ahora espera a que terminen las animaciones.

## 🧩 Módulos
- `toggles.js` → `toggles.js` + `toggle-variants.js`.
- `gallery-modal-template.js` sale de `gallery-modal.js`.

## ♻️ Repeticiones
- `BouncingBall` (B y la plantilla de física); las plantillas usan las mismas piezas que las animaciones.
- Los engranajes usan `Patterns.toPath`, y las etiquetas de la tarjeta comparten una regla.

## 🗄️ Obsoleto
- Los campos `color` del catálogo y el `description` de cada grupo: nada los lee.

# Cambios: bordes al cambiar de tamaño, búsqueda vacía y menos repetición

## 🐛 Errores
- **B** · las bolas pisaban 3 px el borde del rectángulo.
- **B y G** · en pausa (o con «reducir movimiento»), al achicar la pantalla las bolas quedaban fuera.
- **Galería** · una búsqueda sin resultados dejaba la página vacía; ahora lo dice, y el contador se anuncia.

## 🧩 Modular
- `gallery-modal.css` sale de `gallery.css`, y `clipboard.js` de `gallery-modal.js`.

## ♻️ Repeticiones
- `appendTransient()` (W, AH, AJ), `createAnimatedElements()` (K, M, S), `Patterns.toPath()` (F, N),
  `Patterns.createRadial()` (telaraña de AI) y `Effects.randomBetween()`.

## 🗄️ Obsoleto
- Marcados `@deprecated`: `randomDelay`, `randomDuration`, `Transform`, `ViewportSize`, `onButtonClick`,
  `createGrid` y `createStarPattern`.

# Cambios: despliegue, rectángulo áureo, red de nodos y documentación

## 🐛 Errores
- **C1 · Despliegue** · el respaldo quedaba junto al destino, y se podía descargar desde la web. Ahora va a
  `~/respaldos-web-animations` (o `RESPALDOS`), solo para su dueño.
- **C2 · Despliegue** · la raíz de la carpeta copiada no tenía página. Un `index.html` nuevo lleva a la galería.
- **C3 · B** · el rectángulo «áureo» medía hasta 4,89:1. Ahora mide 1,618:1 en cualquier pantalla.
- **C4 · AE** · decía «transferir datos» y no se veía nada viajar. Ahora un dato recorre cada conexión.
- **C7 · Galería** · se quitó la cifra «60-70% Código Reducido», sin origen conocido.

## 📝 Documentación
- **C5, D4** · `02-PENDIENTES.md` al día.
- **C6** · `README.md` y `00-LEEME.md` avisan que las pruebas piden Node 22.
- **D1** · `00-LEEME.md`: dirección tras desplegar y dónde quedan los respaldos.
- **D2** · `00-CONTEXTO_IA.md`: `gears.js`, el `index.html` de la raíz y la decisión del color.

## 🧪 Pruebas
- `scene-behaviour.mjs` comprueba la proporción de B en tres pantallas, y `scene-geometry.mjs`, que los datos de AE
  viajen. Las dos fallan con el código anterior.

# Cambios: revisión visual, contraste y pruebas de cada escena

Entre paréntesis, líneas sumadas y quitadas. Aparte quedan los `common.*` generados.

## 🐛 Animaciones que no hacían lo que decían (+376 −377)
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

## 🧪 Pruebas (+257 −10)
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
