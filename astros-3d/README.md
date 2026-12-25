# Astros en 3D

Visor WebGL de 52 astros: 12 planetas (8 planetas y 4 planetas enanos: Plutón, Ceres, Eris y Makemake), 21 lunas (de la Tierra, Marte, Júpiter, Saturno, Urano, Neptuno y Plutón) y 19 soles (el Sol y 18 estrellas de las constelaciones, entre ellas las de seis constelaciones zodiacales). Cada uno se dibuja con su textura y sus colores, generados en el navegador a partir de su tipo y, en las estrellas, de su temperatura y su color propio, y con su ficha de características reales. Es para el sistema de astrología de genealogía: ofrece la parte visual y los datos de referencia; no calcula ninguna interpretación.

> **Aviso.** La astrología no tiene respaldo científico: ningún astro influye en el carácter ni en el destino de una persona. Este proyecto muestra los astros tal como son, y sus datos son de astronomía. Las lecturas que la astrología les atribuye no están aquí.

## Contenido

| Ruta | Qué es |
|---|---|
| `index.html` | El visor (solo el marcado y los `<script>`). Abre el archivo en el navegador: no hace falta servidor. |
| `css/visor.css` | Los estilos: tema claro y oscuro, la rejilla (lista, visor y ficha) y los controles. |
| `js/visor.js` | El punto de entrada del visor: arma las piezas de `js/visor/` y lleva el estado. |
| `js/visor/` | Las piezas del visor, cada una en su archivo: `matrices.js`, `geometria.js` (vértices de la esfera y del anillo), `formato-ficha.js` (el texto de la ficha), `hoy.js` (la línea de la ficha que dice dónde se ve ahora el astro, calculada con `efemerides/`), `enlaces.js` (el astro que pide la dirección y el enlace a `efemerides/`) y `ajustes-guardados.js` (puras, probadas en Node); `shaders/` (los GLSL), `gpu.js` (compilar, subir mallas y texturas), `recursos.js` (programas y esfera), `astros-en-gpu.js` (texturas por astro, con la caché), `contexto.js` (pedir WebGL2 y recuperarlo si se pierde), `bucle.js` (la animación; solo dibuja cuando algo cambió), `controles.js` (giro, velocidad, idioma y reiniciar), `dibujo/` (los pasos: cuerpo, nubes, anillos y halo), `entrada.js` (gestos y teclado) y `ficha.js` (DOM de la ficha y de la lista). WebGL2 a mano, sin dependencias. |
| `js/texturas.js` | La fachada de las texturas procedurales (con `js/texturas/`, que `index.html` carga antes): `ruido.js` (ruido con semilla), `color.js` (hexadecimal, mezclas, paletas y temperatura), `formas.js` (cráteres, volcanes y dónde hay nubes), `relieve.js` (alturas, mapa de normales, capa de nubes y anillos), `tipos.js` (el color de cada tipo de astro) y `generar.js` (recorre la textura). Funciones puras: corren en el navegador y en Node. |
| `js/nucleo/` | La lógica sin DOM ni WebGL, probada en Node: `camara.js` (vista inicial, límites y cómo cada gesto la mueve), `cache.js` (caché con tope y expulsión del menos usado: como mucho 8 astros en la GPU), `ajustes.js` (el astro empieza quieto, velocidad limitada a un rango lento), `formato.js` (cómo se escriben los números, en la ficha y en las tablas), `sombras.js` (geometría de las sombras de los anillos: es la versión de referencia de lo que hace el shader) y `orientacion.js` (sentido de giro: Venus, Urano y Plutón ya traen la inclinación mayor de 90°, así que no se invierte otra vez). |
| `datos/estatico/astros.json` | La fuente de verdad: nombre, tipo, radio, masa, rotación, órbita, temperatura, atmósfera, anillos y la textura de cada astro. |
| `datos/estatico/nombres.json` | Los nombres de los astros en 30 idiomas (ver «Los nombres en 30 idiomas»). |
| `datos/generado/` | Lo que sale del JSON, **generado**, no se edita a mano: `astros.js` (el catálogo con los valores derivados, para el visor), `nombres.js` (los nombres en 30 idiomas) y `caracteristicas.md` (la tabla de características, por categoría). |
| `herramientas/generar.js` | Lee `datos/estatico/astros.json` y genera `datos/generado/`. Solo usa Node. Sus piezas están en `herramientas/generar/`: `derivados.js`, `filas-de-tabla.js`, `markdown.js` y `modulo-js.js`; los números los escribe `js/nucleo/formato.js`, el mismo que usa la ficha. |
| `00-LEEME.md`, `00-CONTEXTO_IA.md` y `02-PENDIENTES.md` | La guía rápida, el contexto para otra IA y lo que queda por hacer. |
| `pruebas/navegador/` | `visor.js` abre `index.html` en Chromium (Playwright y axe-core, con WebGL por software) y corre los escenarios de `escenarios/`: carga y recorrido de los 52 astros, gestos y teclado, pérdida del contexto WebGL, enlaces, idioma de los nombres y accesibilidad (claro y oscuro, a 1200 y 320 px). No compara píxeles exactos: mide que el lienzo tenga un astro y que cada acción cambie la imagen. `ayudas.js` abre la página y mide la imagen. |
| `pruebas/js/` | `datos-estructura`, `datos-fisica` y `datos-texturas-y-estrellas` (coherencia del catálogo, incluida la tercera ley de Kepler para cada planeta y cada luna, y la luminosidad de cada estrella con su masa), `texturas-*` (colores, generación, capas, normales, cráteres y volcanes), `visor-geometria`, `visor-ficha` y `visor-enlaces` (lo puro de `js/visor/`), `visor-entrada` (los gestos, con un lienzo falso), `ajustes`, `camara`, `cache`, `formato`, `nombres`, `orientacion` y `sombras` (los de `js/nucleo/`), `contraste` (contraste WCAG de los colores de `css/visor.css`, en los dos temas) y `generar` (valores derivados, que lo generado esté al día y la línea de comandos). Las ayudas compartidas son `ayudas-datos.js` y `ayudas-texturas.js`. |

## Uso

Abre `index.html` en el navegador. Elige un astro en la lista (por categoría) y:

- arrastra para girar la vista (con el ratón o con un dedo);
- acerca y aleja con la rueda o pellizcando con dos dedos;
- con el teclado, enfoca la imagen (Tab) y usa las flechas para girar, `+` y `-` para acercar y alejar, e Inicio para restablecer;
- el astro empieza **quieto**: «Girar» lo pone en movimiento, y el deslizador «Velocidad de giro» elige entre una vuelta cada 2 minutos y una cada 10 segundos (por defecto, una cada 52 s). El visor recuerda tu elección en ese navegador;
- «Restablecer vista» vuelve al ángulo inicial;
- la dirección nombra el astro que se ve: `index.html#marte` abre Marte (los ids son los de `astros.json`);
- la ficha del Sol, la Luna y los planetas que calcula [`efemerides/`](../efemerides/README.md) enlaza a esa página, y dice en qué signo y grado se ve ahora desde la Tierra (con el reloj del navegador). Las rutas son relativas: las dos carpetas van una al lado de la otra, en el disco y en el servidor.

«Nombres en» cambia el idioma de los nombres de los astros, en la lista y en la ficha; el resto de la página sigue en español. También se recuerda.

Si el navegador no tiene WebGL2, la página lo dice y la ficha de cada astro sigue disponible.

Para cambiar un valor, edita `datos/estatico/astros.json` y corre:

```
node herramientas/generar.js
```

## Los nombres en 30 idiomas

Están en `datos/estatico/nombres.json`, con el identificador de Wikidata de cada astro. Son las etiquetas de [Wikidata](https://www.wikidata.org) (licencia CC0) pasadas por `herramientas/nombres/limpiar.js`, que quita añadidos como «planeta», deja el chino en simplificado y corrige unos pocos nombres, cada uno con su motivo. **Ninguna persona nativa los ha revisado.**

- El español no está ahí: es el `nombre` de `astros.json`.
- En los idiomas de alfabeto latino, el nombre que falta es el internacional (el inglés). En los demás no se inventa: el visor muestra el inglés y lo marca como inglés para los lectores de pantalla.

Para volver a bajarlos hace falta red, así que lo corre una persona y no la CI:

```
node herramientas/nombres-wikidata.js   # detrás de un proxy: NODE_USE_ENV_PROXY=1 node …
node herramientas/generar.js
```

## Pruebas

```
node --test 'pruebas/js/*.test.js'
node herramientas/generar.js --comprobar
```

La CI corre las dos. `--comprobar` falla si `datos/generado/astros.js`, `datos/generado/nombres.js` o `datos/generado/caracteristicas.md` no coinciden con el JSON. Cualquier otro argumento (por ejemplo, un `--comprobr` mal escrito) falla con código 2 en vez de escribir los archivos sin avisar.

La prueba del navegador (que el visor compile y pinte los 52 astros, los gestos, la pérdida de contexto y la accesibilidad) necesita Playwright y axe-core, que no son dependencias del proyecto:

```
npm install --no-save --no-package-lock playwright axe-core   # y Chromium: npx playwright install chromium
node pruebas/navegador/visor.js
```

La CI la corre en su propio job (`navegador`). En las sesiones en la nube: `NODE_PATH=$(npm root -g) node pruebas/navegador/visor.js`. Si cambias un shader, una textura o los gestos, además abre `index.html` y míralo con tus ojos, también con un tema oscuro y con el teclado: la prueba comprueba que se dibuje un astro, no que se vea bien.

## Decisiones

- **Escala.** Todos los astros se dibujan con radio 1 y giran a la misma velocidad. Así se ven todos, pero no están a escala: el radio, la masa y la distancia reales están en la ficha y en `datos/generado/caracteristicas.md`.
- **Realismo visual, todo procedural.** Los cráteres de los cuerpos rocosos y helados tienen un relieve **plano a propósito** (nada de «hoyos»: los grupos de agujeros pequeños y repetidos incomodan a quien tiene tripofobia): se dibuja la mitad de los cráteres que pide el catálogo, ninguno menor de unos 3 píxeles (a 512 de ancho), con un cuenco poco profundo y un reborde apenas insinuado, sin escalones, y la pared más inclinada no pasa de unos 19°. El terreno entre los cráteres es una mancha suave, sin grano: la inclinación media del relieve es de unos 0,03 (casi liso). Es la preferencia de quien lo usa, y lo controlan `FUERZA_RELIEVE`, `TOPE_INCLINACION`, `DENSIDAD_CRATERES` y `RADIO_MINIMO_CRATER` en `js/texturas/` (`relieve.js` y `formas.js`). Una prueba fija cada uno de esos límites. **Ío** recibe el mismo trato con sus manchas volcánicas: tenía 38 puntos brillantes y los 38 de menos de 40 píxeles; ahora se dibuja menos de la mitad de las que pide el catálogo, más anchas, de borde suave y con la mitad de intensidad (`DENSIDAD_VOLCANES`, `RADIO_MINIMO_VOLCAN` e `INTENSIDAD_VOLCANES`). Medido con el mismo umbral, pasa de 37 puntos a 8. El mapa de normales se calcula en la CPU con las alturas sin redondear (derivarlas en el shader daba píxeles sueltos en el borde de los cráteres), y su ruido fino es mucho menor en el hielo, para que Europa se vea lisa con sus grietas. La Tierra lleva sus nubes en una capa aparte, apenas por encima de la superficie y con su propia deriva (solo se nota con el giro activo). Los anillos echan su sombra sobre el planeta y el planeta, sobre los anillos. `textura.relieve` ajusta la fuerza del relieve astro por astro (1 = normal, 0 = liso) y `textura.capa_nubes` activa la capa de nubes.
- **Comodidad visual.** El movimiento continuo cansa, así que el astro empieza quieto, la velocidad máxima es lenta (una vuelta cada 10 s) y, si el sistema pide reducir el movimiento (`prefers-reduced-motion`), el astro empieza quieto aunque antes se hubiera dejado girando. Los colores de los planetas gaseosos son suaves a propósito, en especial los de Júpiter. Y con el astro quieto no se dibuja nada: solo se vuelve a dibujar cuando algo cambia (un gesto, el giro, el tamaño de la ventana), para no gastar batería en una imagen que no se mueve.
- **Planetas enanos y lunas.** Eris y Makemake no tienen inclinación de eje conocida (`null`, «—» en la tabla). Todas las lunas están en rotación sincrónica con su órbita, y una prueba lo comprueba para detectar datos mal copiados. Los asteroides y cometas no están: tienen forma irregular y el visor solo dibuja esferas.
- **Texturas procedurales.** No se descargan imágenes ni mapas: la textura se calcula en el navegador con ruido con semilla, así que es la misma en cada visita y no depende de la red. No son fotografías ni mapas científicos; los colores son aproximados.
- **Estrellas.** Cada una tiene un color propio y distinto (`textura.color` en `datos/estatico/astros.json`), y un puntito de ese color en la lista. El color es ilustrativo: la temperatura superficial fija su familia (azul, blanca, amarilla, naranja o roja) y se exagera la saturación para distinguirlas; una prueba comprueba que las calientes salgan azuladas y las frías, rojizas. Cada una trae su constelación, y el signo zodiacal cuando la constelación es zodiacal (Hamal en Aries, Aldebarán en Tauro, Pólux en Géminis, Regulus en Leo, Spica en Virgo y Antares en Escorpio). Su radio es poco preciso en cuatro de ellas (Polaris, Betelgeuse, Antares y Deneb): está marcado en la tabla. La edad queda vacía cuando no hay un dato fiable.
- **Accesibilidad.** Los colores cumplen el contraste AA de WCAG en el tema claro y en el oscuro (el botón del astro seleccionado llevaba texto blanco sobre azul claro, con 2,4:1, en el oscuro); el lienzo se maneja también con el teclado y con dos dedos, no solo con ratón y rueda; el nombre accesible del lienzo dice qué astro se ve; y sin JavaScript la página avisa en vez de quedar vacía. El auditor axe-core no da ninguna violación en los dos temas, a 1200 y a 320 px de ancho.
- **Memoria y robustez.** Cada astro ocupa de 5 a 8 MB de texturas en la GPU; se guardan como mucho 8 y se libera el menos usado. Si el navegador pierde el contexto WebGL, el visor lo recupera solo. La rueda en «líneas» (Firefox) se lleva a píxeles, y un lienzo oculto o sin tamaño no rompe la proyección.
- **Sin dependencias.** Ni bibliotecas de WebGL ni CDN. El visor se abre sin red.
- **Datos.** Valores redondeados de la NASA (Planetary Fact Sheet y las fichas de satélites) y de la literatura para las estrellas. Las temperaturas de las lunas pequeñas y de algunas estrellas son aproximadas. La versión de los datos está en `datos/estatico/astros.json` y se sube cuando cambian los datos (hoy, 1.2.0). «Lunas conocidas» de los planetas gigantes son las cifras de NASA de abril de 2025 y siguen subiendo con los descubrimientos.

## Idioma

Todo está en español. Los nombres de los astros están en español (Ío, Ganímedes, Encélado, Júpiter) salvo las estrellas, que usan su nombre propio (Sirio A, Vega, Polaris, Betelgeuse, Antares, Aldebarán, Hamal, Pólux, Regulus, Spica, Rigel, Capella Aa, Arcturus, Procyon A, Altair, Deneb, Fomalhaut A y Próxima Centauri).
