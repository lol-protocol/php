# Citas célebres para Contrastocolor

Apoyo de marketing para el etiquetador POS **Contrastocolor** (el proyecto de etiquetado *part-of-speech* de [`Listado-colores/`](../Listado-colores/)): citas de personas célebres, en varios idiomas, en las que **cada palabra va en el color de su categoría gramatical**. La cita en color enseña lo que hace el etiquetador sin tener que explicarlo.

**Estado: documentación, una paleta provisional con su prototipo, el registro de revisiones y 6 citas candidatas, 5 de ellas verificadas (Bécquer, Sor Juana, Darío, Quevedo y Calderón) y ninguna revisada por una persona todavía.** Las decisiones de diseño se tomaron el 24 y el 25 de octubre de 2026. La candidata restante de [`datos/dinamicos/citas.json`](datos/dinamicos/citas.json), Martí, no tiene texto porque aún no se encontró una edición de 1891 o anterior a 1926 que se pueda leer (ver «Para desbloquear la verificación» en [`PLAN.md`](docs/PLAN.md)), y las frases del prototipo son frases de prueba, no citas.

## Decisiones tomadas

| Tema | Decisión |
|---|---|
| Audiencia | Lectores y público general |
| Canal | El sitio de Contrastocolor y el correo. Sin redes sociales ni impreso por ahora |
| Tono | Cercano y lúdico, con los límites de abajo |
| Idiomas | Los 30 de `Listado-colores/`, con **códigos de 3 letras** (ISO 639-3), como alcance a largo plazo. Hoy solo se publica lo que una persona que habla el idioma haya revisado, y eso es `spa` |
| Etiquetas | Manuales, revisadas por una persona que hable el idioma o, mientras no haya revisión manual, por el [revisor automático](docs/REVISIONES.md) (texto reconstruido y acuerdo con un segundo etiquetador) |
| Script | PHP sin dependencias |
| Marca | «Contrastocolor» directamente, sin marcador |
| Piloto | **1 idioma (`spa`) × 6 citas = 6 fichas**, revisadas por la persona. No habrá revisores nativos de otros idiomas por ahora; los demás idiomas quedan como borrador interno hasta que los haya |
| Medición | Clics y aperturas, **pospuesta**: todavía no hay audiencia ni herramienta de correo. Se prepara el material y la prueba queda pendiente. **Sin ella no sabemos si la cita coloreada sirve más que la plana** |
| Cobertura de los 30 | Una cita original por idioma primero; una «cita ancla» traducida a los 30 después |
| Registro de revisiones | El formato de `Listado-colores/` ([`REVISIONES.md`](docs/REVISIONES.md)) |

**Límites del tono lúdico.** El juego va en el acompañamiento de la pieza (la pregunta, el reto, la pista), nunca en la cita ni en los hechos. Sin burlas a los autores, a un idioma o a quien se equivoque en el juego, y sin prometer nada del producto.

## Qué hay en esta carpeta

Las carpetas separan por tipo de contenido: `datos/estaticos/` (lo que se escribe a mano y casi no cambia: paleta, idiomas, frases de prueba), `datos/dinamicos/` (lo que crece con el trabajo: citas y revisiones), `src/` y `bin/` (código), `web/` (las fuentes del juego), `generado/` (todo lo que producen los scripts: no se edita a mano), `docs/` y `pruebas/`.

| Archivo | Para qué |
|---|---|
| [`IDEAS.md`](docs/IDEAS.md) | Las ideas de contenido y formato, justificadas, con su utilidad, su esfuerzo y de qué dependen. Marca las dos elegidas. |
| [`CRITERIOS.md`](docs/CRITERIOS.md) | Qué citas usar: largo, idiomas, autores, derechos y cómo se verifica cada una. |
| [`PLAN.md`](docs/PLAN.md) | Las fases de trabajo, las preguntas abiertas, cómo se mide si sirve y los riesgos. |
| [`REVISIONES.md`](docs/REVISIONES.md) y [`datos/dinamicos/revisiones.csv`](datos/dinamicos/revisiones.csv) | Quién ha revisado qué, con el formato del registro de `Listado-colores/`. Hoy solo tiene las filas del revisor automático. |
| [`GUIA-REVISION.md`](docs/GUIA-REVISION.md) | Guía para quien revisa en español: qué se mira en una cita, las convenciones de etiquetado de este proyecto, las frases de prueba para practicar y cómo dejar las filas en `datos/dinamicos/revisiones.csv`. |
| [`pruebas/`](pruebas/) | `ejecutar.php`: las pruebas de los validadores, de la paleta, del prototipo y del generador, incluida la puerta que impide generar una cita sin revisar (PHP sin dependencias). `navegador/`: las pruebas en Chromium con Playwright, del comportamiento del juego y de su accesibilidad con axe-core (Node; ver «Accesibilidad»). |
| [`datos/estaticos/paleta.json`](datos/estaticos/paleta.json) | Un color por categoría UPOS, en modo claro y oscuro, y la marca (estilo de subrayado) de cada grupo. **Provisional.** |
| [`datos/dinamicos/citas.json`](datos/dinamicos/citas.json) | Las 6 citas candidatas del piloto en español (Bécquer, Martí, Sor Juana, Darío, Quevedo y Calderón), con qué falta comprobar de cada una. **Cinco `verificada`** (Bécquer, Sor Juana, Darío, Quevedo y Calderón, con texto, edición, dos fuentes y etiquetas puestas por Claude, a la espera de revisión humana) y **una `sin-verificar` y sin texto** (Martí). |
| [`datos/dinamicos/fuentes/`](datos/dinamicos/fuentes/) | Extractos de las fuentes de las citas, cada uno con su origen y el SHA-256 del archivo leído, para que el revisor automático compare el texto. Hoy solo el de `spa-c4` (Project Gutenberg). |
| [`datos/dinamicos/segundo-etiquetador.json`](datos/dinamicos/segundo-etiquetador.json) | Las etiquetas que pone [`etiquetador-pos/`](../etiquetador-pos/) a las citas y frases de prueba en `spa`, para que el revisor automático las compare con las puestas a mano. Generado por `bin/segundo-etiquetador.php`: no se edita a mano. |
| [`datos/estaticos/ejemplos.json`](datos/estaticos/ejemplos.json) | Seis frases de prueba (no son citas) en `spa`, `eng` y `deu`, con sus etiquetas puestas a mano y sin revisión nativa. |
| [`datos/estaticos/idiomas.json`](datos/estaticos/idiomas.json) | Los 30 idiomas con su código de 3 letras y el de 2 de `Listado-colores/`. |
| [`generado/prototipo.html`](generado/prototipo.html) | La paleta en una sola página, sin servidor: leyenda, frases de prueba, tema claro y oscuro, simulación de daltonismo y marcas. Generado: no se edita a mano. |
| [`generado/piezas/`](generado/piezas/) | Las piezas de cita coloreada: `citas-pos.css` (la hoja del sitio) y, por cada frase, un fragmento para el **correo** (`*.correo.html`, estilos en línea, fondo propio, sin imágenes), otro para el **sitio** (`*.sitio.html`, con las clases de la hoja) y otro del juego **«Adivina la categoría»** (`*.juego.html`, que además necesita `citas-pos-juego.css` y `citas-pos-juego.js`). `demo-juego.html` es una página autónoma para probar el juego. Hoy solo hay las de `ejemplos/`, que son frases de prueba y **no son citas**; las de `citas/` aparecerán cuando una cita esté verificada y revisada. Generado: no se edita a mano. |
| [`web/`](web/) | `juego.css` y `juego.js`: las fuentes, escritas a mano, de «Adivina la categoría». `render.php` las copia a `generado/piezas/` (CSS sin dependencias, JavaScript sin dependencias). |
| [`bin/`](bin/) | Los scripts, delgados: `comprobar-paleta.php`, `prototipo.php`, `render.php`, `comprobar-citas.php`, `comprobar-revisiones.php`, `revisar-auto.php` (el [revisor automático](docs/REVISIONES.md)), `segundo-etiquetador.php` (genera el [segundo etiquetador](docs/REVISIONES.md#segundo-etiquetador) del revisor automático con [`etiquetador-pos/`](../etiquetador-pos/), en Python) y `bajar-fuente.php` (baja el texto de una fuente con reintentos y deja su SHA-256). PHP sin dependencias; `segundo-etiquetador.php` además corre Python 3.10 o más. |
| [`src/`](src/) | La lógica, en módulos chicos por tema: `base/` (JSON, texto, fechas, idiomas, la línea de comandos y correr un proceso con tiempo máximo), `citas/`, `revisiones/` (registro y sus filas, validación, revisor automático y segundo etiquetador), `fuentes/` (descarga, urls y dominios), `paleta/` (categorías, CSS, colorimetría, su comparación y su validación), `frases/` (palabras y ejemplos), `render/` (piezas, juego, canales) y `prototipo/`. `rutas.php` guarda las carpetas; `cargar.php` los carga en orden. |

## Idea central

Una cita célebre sola es contenido genérico: cualquiera la publica. Lo que la distingue aquí es verla **coloreada por categoría gramatical** (sustantivo, verbo, adjetivo…), con la misma leyenda en todas las piezas y, siempre que se pueda, **primero en su idioma original** y después traducida.

Un color distinto por palabra no diría nada. El color es **por categoría**: todos los sustantivos comparten color, y así se ve la estructura de la frase. El estándar de categorías es UPOS (Universal Dependencies, 17 categorías; ver `CRITERIOS.md`), el mismo que usa `Listado-paises/` para medir las palabras anotadas de cada lengua.

## Reglas de partida

Heredamos la disciplina de [`marketing/`](../marketing/): ninguna frase entra sin respaldo, y ninguna promesa sobre el producto se publica sin comprobarla.

1. **Cada cita tiene fuente primaria**: obra, edición, página o verso, y dónde se comprobó. Las citas «atribuidas a» sin fuente no entran; las citas falsas de expertos son justo lo que la guía ética del repo ([`psychology-and-marketing/02-ethical-neuromarketing.md`](../psychology-and-marketing/02-ethical-neuromarketing.md)) pide evitar.
2. **Texto original, no traducción de segunda mano.** La traducción sale del original y se marca como borrador hasta que la revise un hablante nativo (como en [`marketing/idiomas/GUIA-REVISION.md`](../marketing/idiomas/GUIA-REVISION.md)).
3. **Ninguna afirmación sobre el producto.** Una cita coloreada no demuestra que el etiquetador acierte. Las etiquetas son manuales y las revisa una persona que hable el idioma, y cada pieza lo dice. El etiquetador de [`etiquetador-pos/`](../etiquetador-pos/) (español) solo se usa como **segundo etiquetador** del revisor automático, para comparar con las etiquetas a mano: no las pone, y que coincida con ellas no demuestra que acierte en otros textos. Si un día se usa un etiquetador externo o el propio Contrastocolor, la pieza lo dice con su versión. Si algo promete una capacidad de Contrastocolor, se verifica antes, como en `marketing/VERIFICACION.md`.
4. **Los colores no son hechos.** `Listado-colores/` aclara que los significados psicológicos y místicos de los colores son tradición o hipótesis. Ninguna pieza presenta un significado de color como un efecto comprobado.
5. **Derechos.** Solo autores de dominio público, y traducciones propias. Los criterios y el límite de fechas están en `CRITERIOS.md`; el caso de la marca «Contrastocolor» está en [`PREGUNTAS-PARA-ABOGADO.md`](../PREGUNTAS-PARA-ABOGADO.md), pregunta 30. Como las piezas llevan el nombre directamente, si esa pregunta acaba en un cambio de nombre hay que reescribirlas.

## Accesibilidad

El juego y los fragmentos se auditaron con **axe-core 4.14.0** (reglas WCAG 2.0, 2.1 y 2.2 de nivel A y AA, y buenas prácticas) en claro y en oscuro, y en todos los estados del juego (al empezar, con una palabra revelada, con todas, y sin JavaScript), el prototipo y los fragmentos de sitio y de correo: **0 violaciones**. Lo repite `pruebas/navegador/` en la CI. Además comprueba lo que axe no mide: el reflujo a 320 px (un zoom del 400 %), el espaciado de texto de WCAG 1.4.12, el modo de alto contraste, el foco del teclado y el comportamiento (pulsar, Intro y Espacio, la leyenda).

La auditoría encontró y corrigió tres problemas reales, que axe **no** detecta y salieron de mirar el árbol de accesibilidad y el modo de alto contraste:

1. La raya que invita a tocar una palabra era un `box-shadow`, que el modo de alto contraste elimina: ahora es un borde.
2. Hasta que se descubría algo, la leyenda era una lista vacía que el lector de pantalla anuncia como «lista»: ahora se oculta entera.
3. Con JavaScript, cada palabra es un botón y la frase no se podía oír de corrido: ahora el script añade la frase entera como texto solo para lectores de pantalla.

**Un falso positivo conocido.** axe marca como «por revisar» `label-content-name-mismatch` en las palabras de un solo carácter («y», «a»), porque no sabe si es una letra o un símbolo. El nombre accesible de cada palabra revelada empieza por su texto visible («y, conjunción coordinante»), así que cumple el criterio 2.5.3; la prueba lo permite expresamente y falla ante cualquier otro «por revisar».

**Lo que no se hizo ni se probó:** un lector de pantalla real (lo más parecido que hay es el árbol de accesibilidad de Chromium), Firefox y Safari. Las palabras del juego son una sola parada de tabulador (`tabindex` itinerante): dentro de la frase se avanza con las flechas, Inicio y Fin.

## Relación con otros proyectos

- [`marketing/`](../marketing/): es el apoyo de marketing de **conce.com** (genealogía) y su README dice que Contrastocolor no usa esos textos. Esta carpeta es el equivalente para Contrastocolor y toma de allí el patrón (traducciones como borrador, guía de revisión nativa y un documento de verificación).
- [`Listado-colores/`](../Listado-colores/): los 30 idiomas y los nombres de color, para las leyendas y para la idea «Una cita, un color». Sus exportes usan códigos de 2 letras (`es`); esta carpeta usa los de 3 (`spa`), y la equivalencia está en `CRITERIOS.md`. Su `exportes/lexico-ud.tsv` ya trae la categoría UPOS de los nombres de color, un punto de partida para etiquetar.
- [`Listado-paises/`](../Listado-paises/): las palabras anotadas por lengua, que deciden en qué idiomas empezar.
- [`copyright-laws/`](../copyright-laws/): los plazos de protección por jurisdicción, para comprobar si un autor es de dominio público. Es informativa y no es asesoría legal.

- [`etiquetador-pos/`](../etiquetador-pos/): el etiquetador en español que `bin/segundo-etiquetador.php` usa para generar `datos/dinamicos/segundo-etiquetador.json`, el segundo etiquetador del revisor automático.

No depende de ningún proyecto en tiempo de ejecución: `render.php` y `revisar-auto.php` leen el JSON ya generado, sin Python.

## Interruptores (opcional)

`php bin/render.php --interruptores=../interruptores --destino=/ruta/otra` genera solo los canales que el interruptor `pos.citas` (de `interruptores/`) tiene encendidos: `sitio`, `correo` y `juego`. El juego incluye `citas-pos-juego.css`, `citas-pos-juego.js` y `demo-juego.html`; la hoja `citas-pos.css` sale si está el sitio o el juego.

- Exige una carpeta de salida distinta de `generado/piezas/`: con el interruptor de fábrica (`pos.citas` apagada) no sale nada, y filtrar sobre `generado/piezas/` borraría las piezas guardadas.
- No se combina con `--comprobar`, que compara `generado/piezas/` con lo que se genera sin filtrar.
- Si el interruptor no se puede leer, sale con código 2 antes de escribir nada. Sin estas opciones, `citas-pos/` no lee nada de fuera.
- Una pieza de un canal apagado se quita de la carpeta de salida si ya estaba.

## Cómo probar esta carpeta

Desde la raíz del repositorio, con PHP 8.3 (la CI también prueba 8.4) y sin instalar nada:

```bash
php citas-pos/pruebas/ejecutar.php            # las pruebas: lo que cada comprobador debe aceptar y, sobre todo, rechazar (unos 3 s; fijan «hoy» con `CITAS_POS_HOY=AAAA-MM-DD`, que también sirve para probar a mano las fechas y el año de corte de los derechos)
(cd citas-pos/pruebas/navegador && npm ci && npx playwright install chromium && npm test)   # el juego en Chromium y axe-core (unos 25 s)
php citas-pos/bin/comprobar-paleta.php        # las 17 categorías, contraste de 4,5:1 en claro y oscuro, colores confundibles (--lista para verlos)
php citas-pos/bin/prototipo.php --comprobar   # generado/prototipo.html al día con datos/ (sin --comprobar, lo regenera)
php citas-pos/bin/render.php --comprobar      # generado/piezas/ al día (sin --comprobar, la regenera). Una cita solo sale si está verificada y revisada
php citas-pos/bin/comprobar-citas.php         # datos/dinamicos/citas.json: fichas completas y ninguna verificada sin texto, edición y dos fuentes
php citas-pos/bin/comprobar-revisiones.php    # revisiones.csv válido
php citas-pos/bin/revisar-auto.php              # qué pondría el revisor automático (--escribir lo escribe, --comprobar sale con 1 si hay algo por poner)
(cd citas-pos && phpstan analyse --no-progress)   # análisis estático, nivel 6 (phpstan.neon.dist; la CI usa PHPStan 2.1)
php citas-pos/bin/segundo-etiquetador.php      # etiqueta con etiquetador-pos/ (Python 3.10+) y reescribe datos/dinamicos/segundo-etiquetador.json (--comprobar: sale con 1 si no está al día)
```

El workflow [`pruebas-citas-pos.yml`](../.github/workflows/pruebas-citas-pos.yml) corre las pruebas y los seis comprobadores (el sexto, `segundo-etiquetador.php --comprobar`), con filtro de rutas, en cada PR que toque esta carpeta, `etiquetador-pos/` o el léxico de colores que este usa.

Para ver el prototipo, abre `citas-pos/generado/prototipo.html` en un navegador: no necesita servidor ni conexión. Para jugar a «Adivina la categoría», abre `citas-pos/generado/piezas/demo-juego.html`.

**Usar el juego en una página.** Carga `citas-pos.css` y `citas-pos-juego.css` en el `<head>`, `citas-pos-juego.js` con `defer`, y pega el contenido de un `*.juego.html`. Sin el script la frase sale coloreada y con su leyenda completa, así que se puede leer aunque falle; con el script, las palabras empiezan en gris y se descubren al tocarlas (con el ratón, el dedo o el teclado: Tab entra en la frase, las flechas, Inicio y Fin pasan de una palabra a otra, e Intro o Espacio la descubren), y la leyenda se va llenando.

**Lo que estas comprobaciones no cubren:** el juego solo se prueba en Chromium: no se ha probado con un lector de pantalla real, ni en Firefox ni en Safari; que el fragmento del correo se vea bien en clientes de correo reales (no se ha probado en ninguno; lleva su propio fondo claro, pero un cliente que invierta los colores o ignore el estilo del subrayado lo cambiaría), que el texto de una cita coincida con su fuente (lo hace una persona al verificar; el validador solo exige que quede anotado con qué), ni hay pruebas de las traducciones (aún no existen), la paleta no se ha probado con personas con daltonismo ni en un correo real, y la simulación de daltonismo es una aproximación.
