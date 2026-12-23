# Registro de cambios de los datos

Versiones de los **datos** de `Listado-colores/` (los CSV y lo que se genera de ellos), no del código del generador. `generar-tabla.py` toma la versión de la primera entrada (la más reciente) y la escribe en `exportes/manifiesto.json`, junto con el número de filas y la suma SHA-256 de cada CSV y de cada exporte. Quien use los datos puede fijar esa versión y comprobar las sumas para saber que tiene lo mismo.

Cuándo subir cada número es decisión de quien cambia los datos; el generador no puede saberlo, pero `--comprobar` falla si el manifiesto no coincide con los archivos, así que cualquier cambio de datos obliga a regenerarlo y se ve en la revisión.

- **Mayor (X):** se quita o se renombra una columna, cambia lo que significa o el orden de las que ya había, o cambia el formato de un archivo de modo que un lector que funcionaba deje de funcionar.
- **Menor (Y):** se añade una columna, un archivo, un idioma, un color o filas nuevas.
- **Parche (Z):** se corrigen datos que ya existían (una traducción, un hex, una referencia) sin cambiar la estructura.

Cada entrada empieza por `## X.Y.Z - AAAA-MM-DD`, va de la más reciente a la más antigua y dice qué cambió. `generar-tabla.py` comprueba el formato.

## 3.0.0 - 2026-12-23

Quita el registro de la revisión por hablantes nativos, que no se hará (mayor: un lector que usaba esos archivos deja de encontrarlos). Los demás CSV y los exportes no cambian.

- **`datos/revisiones.csv` (vacío), `generado/revisiones.md` y la opción `--visor`** pasan a `_Garbage/`, con su código, su plantilla y sus pruebas.
- `cobertura.md` ya no remite a `revisiones.csv`.
- `NOMBRES_UPOS` y `CONTAN`, sin uso desde la 2.0.0, pasan también a `_Garbage/`.

## 2.1.0 - 2026-11-12

Llena huecos del léxico (menor: filas nuevas en `lexico-basico.csv`); no cambia la estructura de ningún CSV.

- **12 lemas nuevos propuestos por IA** (rasgo `origen=ia`): bengalí `lime`, `salmon`, `burgundy`, `scarlet` y `amber`; hindi, húngaro, rumano y griego `lime`; persa `magenta`; vietnamita `salmon`; suajili `beige`. Los huecos pasan de 33 a 21; los que quedan no tienen una palabra de uso corriente o repetirían el lema de otro concepto (por ejemplo, hebreo `maroon` sería `בורדו`, que ya es `burgundy`), y no se inventan.
- Decisión de la persona: no habrá revisión por hablantes nativos. `cobertura.md` y el README lo dicen así; la marca `origen=ia` se conserva como constancia de procedencia y el flujo de `revisiones.csv` sigue disponible para quien quiera usarlo.

## 2.0.0 - 2026-11-11

Quita dos archivos que se guardaban y se derivan sin pérdida de los CSV (mayor: un lector que los usaba deja de encontrarlos). Los CSV de datos no cambian.

- **`exportes/ejemplos.conllu` ya no se guarda.** Se construye con `python3 generar-tabla.py --conllu ejemplos.conllu` (210 frases, el mismo contenido). Sale del manifiesto.
- **`visor-revision.html` ya no se guarda** (pesaba 1,2 MB y repetía los datos de `exportes/colores.jsonl`). Se construye con `python3 generar-tabla.py --visor visor-revision.html` y la CI lo sube como artefacto `visor-revision`.
- **Revisión por hablantes nativos.** `revisiones.md` separa los elementos validados de los que tienen dudas o correcciones pendientes (antes una duda sumaba como revisado). La huella de un lema de léxico ya no incluye `origen=ia`: quitar esa marca al confirmar el lema no caduca la revisión. `generar-tabla.py` resume en una línea, por `stderr`, las revisiones que atender.
- `ambiguedad.md` y `cobertura.md` se remiten el uno al otro: las colisiones de nombres y los lemas compartidos de `cobertura.md` son casos de la lista «Dentro de un idioma» de `ambiguedad.md` (una prueba lo comprueba).
- Dos constantes sin uso (`NOMBRES_UPOS` y `CONTAN`) quedan marcadas `@deprecated`, no borradas.

## 1.2.1 - 2026-11-06

Corrige datos y reglas de la 1.2.0; no cambia la estructura de ningún CSV.

- **`hex_cotidiano` de `green` queda vacío.** La entrada curada de la lista completa para `green` es `#00FF00`, que es el hex de `lime` de CSS: no es un verde de uso corriente. Ahora se descarta toda entrada que sea el hex de *otro* color CSS (solo afectaba a `green`).
- **Una revisión de un elemento que ya no existe no rompe la generación.** Sale como «huérfana» en `revisiones.md` y no cuenta como revisada, en vez de ser un error que obligaba a borrar la fila.
- El resultado es el mismo en lo demás: el cálculo del color CSS más cercano se acelera con una cota exacta (de unos 10 s a unos 4 s) y los archivos generados no cambian.

## 1.2.0 - 2026-10-29

Añade datos y una columna; ninguna columna existente cambia de lugar.

- **Hex cotidiano.** El gazetteer gana la columna `hex_cotidiano` (al final) y la tabla `conceptos` de SQLite la columna del mismo nombre: el matiz de uso corriente de cada concepto del léxico, tomado de la entrada curada de `nombres-completos.csv` con el mismo nombre (vacío si no hay). Es aparte del hex de referencia, que sigue siendo el CSS. Para `lime`, `khaki` y `violet` está más cerca de lo que dice la palabra; para `green` no (`#00FF00`).
- **12 lemas propuestos por IA** en `lexico-basico.csv`, con el rasgo `origen=ia` (suajili: `turquoise`, `violet`, `indigo`, `lavender`, `olive`, `magenta`, `coral`, `khaki`, `amber`; coreano `violet`; ruso y ucraniano `cyan`). Llenan huecos del léxico, pasan de 45 a 33 los lemas que faltan y no repiten el lema de otro concepto. Ningún hablante nativo los ha revisado; `cobertura.md` los lista. Se descartaron dos propuestas (`lilac` en danés, `scarlet` en rumano) porque su lema ya era el de otro concepto.
- Los 33 huecos restantes, los 29 nombres repetidos y los 25 lemas compartidos no se tocan: necesitan hablante nativo.
- El CSV del léxico admite el rasgo `origen=ia` en un lema; cualquier otro rasgo sigue siendo un error.

## 1.1.1 - 2026-10-25

Correcciones de coherencia y completitud de la 1.1.0; no cambia ninguna columna de los CSV de datos salvo la nueva `huella` de `revisiones.csv`, que todavía estaba vacío.

- **Alias con el mismo significado.** `aqua` y `fuchsia` (que comparten hex con `cyan` y `magenta`) decían cosas distintas en español y en los otros 29 idiomas. Ahora llevan el texto de `cyan` y `magenta` (4 celdas de `colores.csv` y 116 de `significados-idiomas.csv`, copiadas, sin traducir nada nuevo). El generador exige desde ahora que dos colores con el mismo hex digan lo mismo.
- **Categorías de los alias.** En el gazetteer y el JSONL, `gris` y `grey` heredan las categorías de `gray`: antes solo las tenía una de las dos formas.
- **`categorias.csv`:** el generador exige que toda palabra tenga `ADJ`, y las notas aclaran que nueve nombres CSS tienen un ejemplo de `ADJ` de contexto web.
- **`cobertura.md`** (nuevo, generado): conceptos del léxico sin lema por idioma, idiomas sin categorías, nombres CSS repetidos con hex distinto y lemas que sirven a dos colores. Hace visible lo que ya estaba pero nadie veía; no corrige nada.
- **Revisión por hablantes nativos:** `revisiones.csv` gana la columna `huella` (la da el visor) y `revisiones.md` una sección «Atención»: revisiones `correcto` caducadas porque el dato cambió, correcciones ya aplicadas o sin aplicar, y desacuerdos entre revisores.
- **Lectura de los CSV:** si varios CSV están mal, el generador los cuenta todos juntos en vez de parar en el primero.
- La fecha de la 1.1.0 pasa del 22 al 24 de octubre, el día en que se fusionó.

## 1.1.0 - 2026-10-24

- **Traducciones de nombres corregidas** en `colores.csv`: 27 celdas de 23 colores en 12 idiomas, para que dos colores CSS de hex distinto dejen de llamarse igual. Los nombres CSS repetidos entre colores de distinto hex pasan de 40 a 29. Se cambia el nombre que peor encaja de cada par, no los dos, y solo donde había un nombre distinto de uso corriente:
  - Hindi: la familia de los grises se llamaba `भूरा` («marrón», que es `brown`), en contradicción con el léxico del propio proyecto. Ahora usa `स्लेटी` (el lema del léxico) y, con «slate», `धूसर` (14 colores).
  - Ruso `cyan`: `голубой` → `циан` (`голубой` es «azul claro», `lightblue`). Ucraniano `cyan`: `блакитний` → `ціан`.
  - Finés `navy`: `tummansininen` → `laivastonsininen` (`tummansininen` queda en `darkblue`).
  - Árabe `magenta`: `أرجواني` → `ماجنتا` (`أرجواني` queda en `purple`).
  - Chino `crimson`: `深红色` → `绯红色` (`深红色` queda en `darkred`).
  - Coreano `lightgreen`: `연두` → `연초록` (`연두` queda en `yellowgreen`).
  - Vietnamita: `lightblue`, `lightgreen` y `palegreen` se llamaban `xanh nhạt`; ahora `xanh dương nhạt`, `xanh lá nhạt` y `xanh lá non`.
  - Indonesio `crimson`: `merah tua` → `merah padam` (como en el léxico; `merah tua` queda en `darkred`).
  - Danés `lightpink`: `lyserød` → `lys lyserød` (`lyserød` queda en `pink`).
  - Polaco `purple`: `fioletowy` → `purpurowy`; checo `purple`: `fialová` → `purpurová` (`fioletowy` y `fialová` quedan en `violet`).
- **Categorías gramaticales** (`categorias.csv`, `categorias.md`): 210 filas con las categorías (`ADJ`, `NOUN`, `PROPN`, `VERB`, las de Universal Dependencies) con que puede aparecer cada palabra de color de una sola palabra, con una frase de ejemplo por categoría. Cubre 61 palabras en inglés y 32 en español. El JSONL gana la clave `categorias`, el gazetteer la columna `categorias` (al final) y la base SQLite la tabla `categorias`.
- **Exportes para spaCy y Universal Dependencies** (nuevos, en `exportes/`): `spacy/<código>.jsonl` (patrones de `EntityRuler`, uno por forma del gazetteer en cada uno de los 30 idiomas, 5.785 en total; probados con spaCy 3.8), `lexico-ud.tsv` (264 formas de inglés y español con lema, `UPOS` y `FEATS`) y `ejemplos.conllu` (las 210 frases de `categorias.csv` en CoNLL-U, con anotada solo la palabra de color). El manifiesto los incluye. `categorias.csv` exige además que la ocurrencia sea una palabra sola y salga una sola vez en su frase.
- **Flujo de revisión por hablantes nativos** (nuevo): `revisiones.csv` (el registro, vacío por ahora), `revisiones.md` (cobertura por idioma y pendientes) y `visor-revision.html` (un visor de un solo archivo para marcar nombres, significados, léxico y categorías como correcto, a corregir o dudoso y sacar las filas del registro; probado en Chromium). `revisiones.csv` no entra en el manifiesto.
- Son propuestas de un asistente de IA, sin revisión de hablantes nativos. Las 29 colisiones que quedan son sobre todo lenguas que no distinguen los dos colores (púrpura y violeta en hebreo, persa, bengalí, suajili…) o casos en los que no había un nombre distinto del que estuviera seguro; no se tocan sin un hablante nativo.

## 1.0.0 - 2026-10-19

Primera versión numerada. Antes no hubo versiones: los cambios anteriores están en el historial de git.

Contenido de esta versión:

- Siete CSV de datos: `colores.csv` (148 colores CSS con su forma natural en inglés, su nombre en 30 idiomas y dos significados en español), `significados-idiomas.csv` (los significados en los otros 29 idiomas), `lexico-basico.csv` (38 términos de color de uso real en los 30 idiomas), `evidencia.csv`, `significados-culturales.csv`, `referencias.csv` y `nombres-completos.csv` (31.935 nombres con su hex, su color CSS más cercano, la distancia y la banda de cercanía).
- Exportes: `exportes/colores.jsonl` (una línea por color) y `exportes/gazetteer.tsv` con ocho columnas: `forma`, `idioma`, `fuente`, `tipo`, `concepto`, `hex`, `rasgos` y `forma_normalizada`.
- La base SQLite que construye `python3 generar-tabla.py --sqlite ruta.db`, con `nombre_normalizado` en `nombres` y `forma_normalizada` en `lexico`.
- `exportes/manifiesto.json`, con la versión, las filas y las sumas de lo anterior.
- `ambiguedad.md`, el informe de las formas que designan más de un color, y `auditoria-nombres.md`, el de los nombres sospechosos de la lista completa.

Escrito por un asistente de IA y sin revisión de hablantes nativos: las traducciones de los nombres y de los significados, el léxico básico, las formas naturales y los matices culturales.
