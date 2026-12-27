# Animaciones Web

Galería de 36 animaciones en HTML, CSS y JavaScript sin dependencias ni paso de
build. Cada animación es una página independiente que comparte estilos y
utilidades comunes.

## Ver la galería

Abrir [`src/animations/index.html`](src/animations/index.html) en un navegador.
Tiene búsqueda, filtros por grupo y categoría, y por cada animación un botón
para copiar el código de inserción y otro con sus detalles técnicos.

Cada animación también se puede abrir sola, por ejemplo
`src/animations/animacion-k.html`.

## Estructura

```
web-animations/
├── index.html                         Lleva a la galería a quien abre la raíz de la carpeta
├── data/
│   └── catalog.js                     Metadatos de las 36 animaciones (data estática, sin lógica propia
│                                      más allá de 2 getters)
├── src/
│   ├── animations/
│   │   ├── index.html                 Galería (marcado nada más)
│   │   ├── gallery.css                Estilos exclusivos de la galería
│   │   ├── gallery-modal.css          Estilos del modal de detalles
│   │   ├── clipboard.js               Copiar al portapapeles (con respaldo para páginas no seguras)
│   │   ├── gallery-card-template.js   La tarjeta de cada animación
│   │   ├── gallery-controller.js      Busca/filtra las 36 animaciones y arma las tarjetas
│   │   ├── gallery-modal-template.js  El HTML del modal
│   │   ├── focus-trap.js              Tab no sale de un diálogo abierto
│   │   ├── gallery-cards.css          La rejilla y las tarjetas
│   │   ├── gallery-modal.js           Modal de detalles y «Copiar iframe»
│   │   └── animacion-<id>.{html,css,js}
│   └── helpers/
│       ├── common.css                 GENERADO (bin/build-common-css.js) — variables, clases base y keyframes
│       ├── common.js                  GENERADO (bin/build-common.js) — AnimationToggle, AnimationManager, helpers
│       ├── common/                    Fuente de los dos de arriba, partida por responsabilidad:
│       │                              toggles.js, sequence-toggle.js, toggle-variants.js, dom.js, physics.js, bouncing-ball.js, animation-manager.js,
│       │                              visuals.js, patterns.js, svg-patterns.js, gears.js (common.js) y
│       │                              tokens.css, accessibility.css, base.css, chrome.css,
│       │                              gradients.css, animations.css (common.css)
│       └── animation-templates.js     Plantillas para generar animaciones nuevas
├── bin/
│   ├── armar-comun.js                 Lo que comparten los dos build-common (unir módulos, --comprobar)
│   ├── build-common.js                Arma common.js desde src/helpers/common/*.js (--comprobar valida)
│   └── build-common-css.js            Arma common.css desde src/helpers/common/*.css (--comprobar valida)
├── tests/
│   ├── gallery-metadata.mjs           Test automático: la galería, las páginas y esta tabla cuentan lo mismo
│   ├── smoke.mjs                      Test automático (corre en CI)
│   ├── particles-in-bounds.mjs        Test automático: las partículas de G no se hunden en el piso ni en las paredes,
│   │                                  tampoco al achicar o agrandar la ventana
│   ├── matrix-rain.mjs                Test automático: la lluvia de código de R cae por todo el ancho y sin pisarse
│   ├── physics-object.mjs             Test automático: PhysicsObject (ceros, modos clamp y reflect, bordes de la ventana)
│   ├── common-helpers.mjs             Test automático: alternadores (un solo callback al reanudar), red radial con los
│   │                                  anillos cerrados, la plantilla de secuencias junto a common.js y AnimationManager
│   │                                  que en pausa no pide cuadros
│   ├── gallery-modal.mjs              Test automático: el modal de la galería (cierre con ×, fondo y Escape; diálogo
│   │                                  accesible con el foco dentro; «Copiar iframe»)
│   ├── gallery-controls.mjs           Test automático: filtros, búsqueda, enlaces del modal y código copiado
│   ├── animation-motion.mjs           Test automático: las 36 animaciones se ven moverse y «Pausar» las congela enteras
│   ├── scene-geometry.mjs             Test automático: el dibujo es el que dice el nombre (engranajes que encajan, laberinto
│   │                                  sin atravesar paredes, espiral, ramas, panal, prisma…)
│   ├── scene-behaviour.mjs            Test automático: lo que hace cada escena con lógica propia, y que las 36 caben en un
│   │                                  teléfono
│   ├── adapts-to-viewer.mjs           Test automático: quietas con «reducir movimiento», alcanzables en pantallas bajas y
│   │                                  física a la misma velocidad de 30 a 144 Hz
│   ├── manual-suites.mjs              Test automático: ejecuta las suites manuales desde sus botones
│   ├── support.mjs                    Lo que comparten los tests automáticos (rutas, Chromium, informe)
│   ├── index.html                     Página de las suites manuales: validación, accesibilidad y rendimiento
│   ├── suite-base.js                  Base común de esas suites (SuiteBase)
│   └── manual-suites.css              Estilos de su página y de los informes
├── docs/
│   ├── guides/                        Patrones DRY y módulos compartidos
│   ├── analysis/                      Reportes de errores y su estado actual
│   └── testing/                       Guías de testing, accesibilidad y rendimiento
├── manifiesto.tsv                     Un renglón por archivo versionado (descripción, líneas,
│                                      lenguaje, calidad, comentarios, datos en duro, emojis, pruebas)
└── _Garbage/                          Archivos obsoletos que ninguna página carga
                                       (ver su README)
```

`manifiesto.tsv` detalla cada `animacion-<id>.{html,css,js}` uno por uno (no solo el patrón de
arriba). Lo escribe `python3 .github/scripts/manifiesto.py web-animations` (desde la raíz del
repo); `--comprobar` dice si quedó desactualizado. Las descripciones se conservan entre corridas.

`gallery.css` y `gallery-controller.js` son exclusivos de `index.html` (la galería): ninguna
`animacion-<id>.*` los carga. No confundirlos con `common.css`/`common.js`, que sí cargan las 36.

`data/` separa la data estática del proyecto (hoy solo `catalog.js`, los metadatos de las 36
animaciones) del código en `src/`: no tiene lógica propia más allá de dos getters chicos
(`getAllAnimations`, `getAnimationById`) que leen ese catálogo.

`src/helpers/common.js` y `common.css` son los únicos archivos que las 36 animaciones cargan
(`<script src="../helpers/common.js">`, `<link href="../helpers/common.css">`): no cambies su
nombre ni su ruta. Su contenido se escribe desde `src/helpers/common/`; tras tocar algo ahí, `node
bin/build-common.js` regenera `common.js` y `node bin/build-common-css.js` regenera `common.css`
(ambos desde `web-animations/`), y `--comprobar` en cada uno dice si quedó desactualizado.

## Crear una animación

Una página nueva enlaza los helpers con rutas relativas a
`src/animations/`:

```html
<link rel="stylesheet" href="../helpers/common.css">
<link rel="stylesheet" href="animacion-ak.css">
...
<button class="control-btn" onclick="toggle.toggle()">Pausar/Reanudar</button>
<script src="../helpers/common.js"></script>
<script src="animacion-ak.js"></script>
```

El título va en un `<h1>` dentro de `.info-panel`, y todo el contenido dentro de
`<main class="animation-main">`, para los lectores de pantalla.

Y en su `.js`, un `AnimationToggle` con el selector de los elementos
animados por CSS:

```js
const toggle = new AnimationToggle('.mi-elemento');
```

Para animaciones que no se pausan por CSS (loops de física, emisores de
partículas, secuencias) hay subclases en `common.js`: `ManagerToggle` (con un
`AnimationManager`), `ParticleEmitterToggle` y `SequenceToggle`. Los elementos que
se crean y se borran solos se quitan con `animationend`, no con `setTimeout`, para
que la pausa también los congele. Después, agregar la entrada en `data/catalog.js` para que
aparezca en la galería.

## Tests

Piden Node 22 o más (el `nodejs` de `apt` en Ubuntu 24.04 es el 18: instala el 22 con `nvm` o NodeSource).

```bash
npm ci
npx playwright install --with-deps chromium   # la primera vez: baja Chromium (pide sudo)
npm test
```

`npm test` corre estos chequeos y falla si alguno falla. Primero `node
bin/build-common.js --comprobar` y `node bin/build-common-css.js --comprobar` (sin navegador):
que `common.js` y `common.css` estén al día con sus módulos en `src/helpers/common/`. Después
`tests/gallery-metadata.mjs` (sin navegador): cada animación se nombra en tres
lugares, la tarjeta de la galería (`data/catalog.js`), la propia página (su `<title>`,
su encabezado y su descripción) y la tabla de más abajo, y los tres tienen que
llamarla igual; además, la dificultad de cada tarjeta tiene que
tener color en el modal de detalles. Después `tests/smoke.mjs` abre las 37
páginas en Chromium y falla si alguna tiene un error de JavaScript, un recurso
que no carga, `common.css`/`common.js` sin aplicar, o un botón de pausa que no
responde. Si ya tienes un Chromium instalado (en los contenedores de la nube la versión no es
la que baja Playwright), pásalo con `CHROMIUM=/ruta/al/chromium npm test`. Después
`tests/particles-in-bounds.mjs` avanza la lluvia de partículas (G) 1.500 cuadros, con
números al azar de semilla fija, y falla si alguna partícula queda bajo el piso o fuera
de una pared; lo repite al achicar y al agrandar la ventana, porque los bordes siguen
su tamaño. `tests/matrix-rain.mjs` comprueba que la lluvia de código (R) cae por todo el ancho y sin
pisarse. `tests/physics-object.mjs` prueba `PhysicsObject` en una página
mínima: que un `0` pasado como configuración se respete, los dos modos de rebote y que
los bordes por defecto sean los de la ventana. `tests/common-helpers.mjs` fija que
`SequenceToggle` y `ParticleEmitterToggle` hagan una sola cosa al reanudar con `toggle()`,
que `createRadialWeb` cierre cada anillo y que el código de la plantilla `jsSequenceAnimation`
se cargue junto a `common.js`. `tests/gallery-modal.mjs` abre el modal de detalles
de la galería y comprueba que se cierre con la ×, con el fondo y con Escape, que sea un diálogo
accesible (`role`, `aria-modal`, foco dentro, Tab que da la vuelta y foco de vuelta al cerrar) y
que «Copiar iframe» avise de que copió. `tests/gallery-controls.mjs` prueba el resto de la
galería: que cada filtro muestre lo suyo y deje marcado solo su botón, que toda categoría tenga
botón, que la búsqueda no exija tildes, que los enlaces del modal existan y que el código que
copia 📋 funcione pegado en otra página. `tests/animation-motion.mjs` falla si en
alguna de las 36 no se ve nada en movimiento, y si al pausarla algo sigue moviéndose, aparece o se
borra. `tests/scene-geometry.mjs` y `tests/scene-behaviour.mjs` comprueban que cada animación con lógica propia dibuje
y haga lo que dice su nombre. `tests/adapts-to-viewer.mjs` comprueba que con «reducir movimiento» empiecen quietas, que en
una pantalla baja se alcancen el título y el botón, y que la física no dependa de los Hz de la
pantalla. Por último `tests/manual-suites.mjs` ejecuta las suites manuales. Todo corre en CI en cada push.

`tests/index.html` es la página de esas suites manuales (validación, accesibilidad WCAG 2.1 AA y
rendimiento) — ver `tests/README.md` (sin enlace: las pruebas no se despliegan).

## Animaciones

| Grupo | ID | Animación | Categoría |
|---|---|---|---|
| Iniciales | A | Vuelo 3D | 3D |
|  | B | Círculos Rebotadores | Física |
|  | C | Página Volteándose | 3D |
|  | D | Cubo 3D | 3D |
|  | E | Pirámide Construyéndose | Patrones |
|  | F | Polígono Morphing | Patrones |
|  | G | Lluvia de Partículas | Física |
|  | H | Hoja Cayendo | Física |
|  | I | Péndulo | Mecánico |
|  | J | Bola Rodando por Laberinto | Movimiento |
|  | K | Barras Ecualizador | Patrones |
|  | L | Círculos Concéntricos | Patrones |
|  | M | Grid de Puntos Deformándose | Patrones |
|  | N | Espiral Hipnótica Rotando | Patrones |
|  | O | Tinta Derramándose | Efectos |
|  | P | Tela Ondeando al Viento | Efectos |
|  | Q | Aurora Boreal | Efectos |
|  | R | Efecto Matriz (Código Cayendo) | Efectos |
|  | S | Dominó Cayendo en Secuencia | Física |
|  | T | Engranajes Rotando | Mecánico |
|  | U | Reloj Analógico Animado | Mecánico |
|  | V | Brújula Girando | Mecánico |
| Extendidas | W | Onda Gravitacional | Efectos |
|  | X | Rayos Fractal | Patrones |
|  | Y | Patrón Hexagonal | Patrones |
|  | Z | Zoom Infinito | Efectos |
| Complejas | AA | Prisma de Luz | Efectos |
|  | AB | Engranajes Giratorios | Mecánico |
|  | AC | Nebulosa Estelar | Efectos |
|  | AD | Espejos Recursivos | 3D |
|  | AE | Nodo de Red | Patrones |
|  | AF | Mandala Geométrico | Patrones |
|  | AG | ADN Helicoidal | 3D |
|  | AH | Lluvia de Estrellas | Efectos |
|  | AI | Telaraña Oscilante | Efectos |
|  | AJ | Reloj de Arena | Física |

Respetan `prefers-reduced-motion`: con esa preferencia activa, las animaciones empiezan
quietas y se mueven solo si se pulsa «Reanudar». W, AH y AJ, que sueltan ondas, estrellas
y arena, empiezan sin ellas.
