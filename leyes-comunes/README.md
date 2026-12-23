# Código compartido de `privacy-laws/` y `copyright-laws/`

Lo que los dos módulos hacían igual y se mantenía sincronizado a mano (y ya se desincronizó una vez: ver #140)
vive aquí una sola vez. Cada script del proyecto queda como un envoltorio que dice solo lo suyo y llama al núcleo:

| Núcleo | Lo usan | Qué hace |
|---|---|---|
| `js/check-links.js` | `scripts/check-links.js` | Comprueba que los enlaces de referencia siguen respondiendo. |
| `php/cache-texts.php` y `php/html-to-text.php` | `scripts/cache-texts.php` | Guarda el texto de la página de cada ley (robots.txt, un pedido por URL, HTML a Markdown). |
| `js/record-changes.js` | `scripts/record-changes.js` | Anota en `changes.csv` lo que cambió en el CSV maestro, o con `--check` falla si algo cambió sin anotarse. |
| `js/replace-url.js` | `scripts/replace-url.js` | Cambia una URL de referencia muerta por otra en el CSV maestro y en `source_urls.csv` (donde cada URL vive una vez) de una vez (`npm run replace-url -- <vieja> <nueva>`). |
| `js/apply-research.js` | `scripts/apply-research.js` | Convierte un CSV de hallazgos (`code,field,value,conf,source`) en filas nuevas y celdas corregidas, cada una con su fuente en `field_sources.csv`; marca `(unconfirmed)` lo de confianza baja y no escribe nada que la validación del proyecto rechace. |
| `js/sources.js` | `scripts/sources.js` | Edita los dos archivos de fuentes sin calcular ningún hash a mano: `npm run sources -- add <CÓDIGO> <campo> <url>` y `npm run sources -- fix` (recalcula los ids de las URL editadas a mano, ordena y quita las que nadie usa). |
| `js/verify.js` | `scripts/verify.js` | La parte repetible de contrastar los valores marcados `(unconfirmed)` con el texto de sus fuentes (`npm run verify`): `plan` lista los países con valores sin confirmar (con `--curated`, también los de las filas que nunca se contrastaron) y escribe una tarea por país; `apply` aplica los hallazgos de `out/<código>.csv` una ley a la vez, con `apply-research-core.js`. |
| `js/translations.js` | `scripts/translations.js` | Cobertura de las traducciones automáticas, lo que falta por idioma, importación de las hechas y `--prune` (quita las traducciones de textos que ya cambiaron). |
| `js/dataset.js` | `scripts/lib/dataset.js` (los dos re-exportan lo suyo) | Nombres de los archivos de datos, niveles de confianza, `isRealDate`, `isHttpUrl`, `isPrivateHost`, las reglas de fila comunes (`createCheckStatus`, `checkLastCheckedDate`, `checkPending`, `checkReferenceUrl` y `createCheckMemberships`, los tres estados de tratados y marcos), `createParseMaster(parse)`, los avisos de fuentes más nuevas o viejas que su fila, `toCsv`/`writeCsv`, `findLaw` y `withSideData`. Solo usa módulos de Node, sin paquetes. Además trae `createDataset({ masterCsv, dataDir, columns, metaFields, translatedFields, parseMaster, validateRecords, validateSources })`, que arma lo que es igual pero necesita algo de cada módulo (`loadMaster`, `loadSide`, `loadAndValidate`, `diffRecords`, `validateTranslations`, `validateChanges`, `translationDictionaries`, `translatableValues`, `applyWrites`); cada `dataset.js` lo llama una vez y re-exporta el resultado. Lo que sí cambia entre módulos (columnas, regiones, qué reglas aplica a cada fila y el `parse` de `csv-parse`) se queda en cada `dataset.js`. |
| `js/validate-csv.js` | `scripts/validate-csv.js` | Corre la validación del proyecto, imprime los problemas y escribe el resumen de GitHub Actions. |
| `php/importer.php` | `import_database.php` | Importa el CSV a MySQL / MariaDB: conexión por `DB_*`, esquema, transacción (`--import` reemplaza y se puede repetir), fechas estrictas y los comandos. `--create-schema` y `--all` piden `--yes`, porque borran la base. |
| `php/database-check.php` | `tests/database_check.php` | Compara la base con el CSV maestro, columna por columna. Lo corre el job `database` de `laws-modules.yml`. |
| `js/importer-tests.js` | `tests/importer.test.js` | Pruebas del importador que no necesitan servidor: columnas, anchos de `VARCHAR`, `--yes` y fechas. |
| `comprobar-copias.js` | el job `copias` de `laws-modules.yml` | Comprueba que las copias que se mantienen idénticas a propósito (ver abajo) lo siguen siendo. Sus pruebas son `comprobar-copias.test.js` (`node --test 'leyes-comunes/*.test.js'`). |
| `copiar-web.js` y `web/` | `app/` y `api/` | La fuente única de la web y la API que son iguales en los dos módulos, y el comando que las copia (ver abajo). Sus pruebas son `copiar-web.test.js`. |
| `plantillas/` | `app/index.html` | La página, que solo cambia en el icono, las columnas de la tabla y los textos: `index.html` es la plantilla y `pagina.js` la completa con lo propio de cada módulo y su catálogo inglés. La escribe también `copiar-web.js`. |
| `js/run-main.js` | el final de cada `scripts/*.js` | `runMain(import.meta.url, main)`: corre `main` solo si el archivo es el que arrancó Node, y convierte un error en «Error: …» con código 2. |
| `js/dataset/validate-sources.js`, `js/dataset/check-identity.js` | `scripts/lib/dataset/validate-sources.js` y `check-identity.js` | `createValidateSources({ columns, metaFields, unit })` y `createCheckIdentity({ columns, regions, requiredFields })`: las reglas de `field_sources.csv` y de identidad de cada fila, que eran idénticas salvo la palabra «country» / «jurisdiction». Cada módulo conserva un envoltorio de tres líneas. |
| `js/dataset/validate-records.js` | `scripts/lib/dataset/validate-records.js` | `createValidateRecords({ columns, regions, requiredFields, checks })`: recorre las filas del CSV maestro con las reglas comunes (identidad, estado, última revisión, cambio previsto) más las de los campos de cada módulo, que están en su `check-law.js`. |
| `php/database.php` | importador y comprobación de la base | `connectDatabase()` y `databaseServer()`: la conexión por `DB_*`. |
| `php/cache-texts/run-program.php` | caché de textos | `runProgram()`: corre `pdftotext` o el navegador sin shell, con límite de tiempo y de tamaño. |
| `js/cli-args.js` | los `main` de los scripts | `cliArgs(argv)` (posicionales, `option`, `list`, `has`, `dry`) para la lectura suelta y `parseStrict(argv, defaults, rules)` para la estricta, que falla con `unknown option`. Antes cada script tenía su copia. |
| `js/build.js` | `scripts/reorganize-by-*.js` | `createBuild({ dataset, bundleKey, unit })`: valida el CSV maestro y escribe lo generado, o con `--check` falla si está desactualizado. Los dos scripts quedan en un envoltorio. |
| `php/csv.php` | importador, comprobación de la base y caché de textos | `csvReadFile()` / `csvReadRows()` (sin BOM, sin líneas vacías, filas cortas rellenas) y `stripUtf8Bom()`. Su prueba es `csv-php.test.js`. |

## Qué vive aquí y qué no

Vive acá todo lo que no depende de qué módulo lo llama. Lo que sí depende del módulo lo pasa cada envoltorio:

- `check-links.js`: la columna de la URL (`website_url` o `linked_resources`), la etiqueta de la unidad para el
  resumen (`country` o `jurisdiction`), el `User-Agent` y el propio `./lib/dataset.js` de cada proyecto
  (columnas distintas), con `createCheckLinks({ urlField, unit, userAgent, dataset })`.
- `record-changes.js` y `translations.js`: solo el `./lib/dataset.js` del proyecto, con
  `createRecordChanges({ dataset })` y `createTranslations({ dataset })`.
- `validate-csv.js`: el `loadAndValidate` del proyecto y el título del resumen, con
  `validateCsv({ loadAndValidate, title })`.
- `cache-texts.php`: ocho constantes que define el envoltorio antes de hacer `require` del núcleo (`BUNDLE_KEY`,
  `URL_FIELD`, `USER_AGENT`, `UNIT`, `BUILT_DIR`, `SOURCE_DIR`, `CACHE_DIR` y `SCRIPT_FILE`; las explica el encabezado de
  `php/cache-texts.php`). La ayuda que imprime el script sale del comentario del envoltorio, así que cada proyecto
  conserva la suya.
  Con `--field-sources` el núcleo baja además las URL que `field_sources.csv` cita (por `source_id`, resueltas con `source_urls.csv`) para cada campo (plazo, sanciones…)
  cuando no son la URL de referencia de la ley: una descarga por URL distinta, guardada como `<ley>--<8 hex del sha1>.md`.
  Sin la opción, esos archivos se tratan como textos que salieron del dataset y se borran.
  Los PDF se convierten con `pdftotext` (poppler-utils) si está instalado; si no, se saltan, como las páginas que
  necesitan JavaScript. En local: `sudo apt-get install poppler-utils` (Debian y Ubuntu) o `brew install poppler` (macOS);
  `laws-textos-oficiales.yml` lo instala en el runner. Las pruebas del PDF se saltan si no está.
  Con `--browser`, una página que sin JavaScript no tiene texto se renderiza con Chrome sin cabeza (`chrome-headless-shell`,
  `google-chrome` o `chromium`; la variable `CHROMIUM` manda) y se vuelve a leer: solo para URL que ya pasaron la guarda de
  direcciones privadas y `robots.txt`, y pensado para un runner, porque el navegador hace las peticiones de la página.
  Va con el user-agent del navegador (cualquier `--user-agent` cuelga este Chrome con `--dump-dom`). Las pruebas se
  saltan si no hay navegador.

Cada envoltorio conserva además el comentario de uso de su script y, en `record-changes.js` y `translations.js`,
reexporta las funciones que usan las pruebas, para que los `import` de las pruebas no cambien.

Casi ninguno tiene pruebas propias (la excepción es `robots-parse.test.js`, del analizador de `robots.txt`, que corre con `node --test 'leyes-comunes/*.test.js'`): los prueban las de `privacy-laws/tests/` y `copyright-laws/tests/`, que siguen
corriendo contra el script de su propio proyecto.

## Lo que sigue duplicado, y por qué

- **`app/` y `api/`**: se sirven como archivos estáticos desde la carpeta de cada proyecto, sin paso de build, así que no
  pueden importar de aquí. Lo que es igual en los dos se edita **una sola vez en `web/`** y `node leyes-comunes/copiar-web.js`
  lo copia a los dos módulos (con `--comprobar`, que corre la CI, falla si una copia no está al día). Un archivo se comparte
  por estar en `web/`; si deja de ser igual en los dos módulos, se saca de ahí. Lo propio de cada módulo está en
  `app/lib/domain/module.js` (cómo llama a sus entradas y qué membresías sigue: marcos o tratados), `hooks` (vista), `CONFIG`
  (filtros) y las constantes de `api.php`. Los textos iguales en los dos están en `translations/<idioma>/common.js`.
- **`scripts/lib/dataset/`**: quedan las columnas de cada módulo (`constants.js`), las reglas de sus campos (`check-law.js`)
  y envoltorios de pocas líneas. El núcleo está en `js/dataset/`.
- **`tests/`**: las pruebas que dicen lo mismo en los dos módulos viven una vez en `leyes-comunes/tests/` como
  `define<Nombre>(ctx)`, y cada módulo conserva un archivo de pocas líneas que le pasa lo suyo (`tests/<nombre>.test.js`).
  Lo que cambia entre los dos (el campo de la URL, la clave del bundle, la palabra «country»/«jurisdiction», un
  código de ejemplo, los presupuestos de tamaño) está en el perfil `tests/helpers/profile.js` de cada módulo (`P`).
  Las que dependen de datos propios (reglas de sus campos, tarjetas) se quedan en cada módulo.
  Los helpers que no dependen del módulo (`tests/helpers/php-server.js`, `names/`, `sandbox.js`) y los entornos que cada módulo crea con lo suyo (`cache-texts-env.js`, `api-env.js`, `i18n-env.js`, `data-env.js`, `apply-research-env.js`, `browser.js`) están en `leyes-comunes/tests/helpers/`.
  Los scripts terminan con `runMain(import.meta.url, main)` (`js/run-main.js`).

Los envoltorios de pocas líneas que son idénticos en los dos módulos (casi todos de `tests/`, más `scripts/verify.js` y
`scripts/lib/dataset/core.js`) los vigila `comprobar-copias.js`: falla en CI si uno deja de ser igual.

## Sitios que rechazan a los runners

`data/hosts-that-refuse-runners.txt` lista los hosts que están vivos pero rechazan la conexión
(`ECONNREFUSED`) de los servidores de GitHub Actions. En ellos, ese error es un aviso y no un enlace
roto: sin la lista, cada corrida los marcaba en rojo y la issue automática de los enlaces rotos no se
cerraba nunca. Entran solo después de verlos rechazar al runner más de una vez, y con el motivo al
lado. El rechazo es intermitente: el mismo host que falla en una corrida suele responder en la
siguiente, así que la lista crece con los casos que se vean en CI, no con un diagnóstico del sitio. No esconde enlaces muertos: un host que desaparece falla antes, en DNS, y eso sigue siendo roto.
Un puerto cerrado en cualquier otro host también.

## Por qué no es una dependencia entre `privacy-laws/` y `copyright-laws/`

Ninguno de los dos importa del otro: ambos importan de esta carpeta, un tercero
sin lógica propia de ninguno de los dos módulos. La única dependencia entre
proyectos documentada en el README raíz (`phone-directory/` → `defamatory-content-review/`)
no cambia.

## Las fuentes: `source_urls.csv` y `field_sources.csv`

Cada URL de referencia vive una sola vez en `source_urls.csv` (`source_id,url`), y `field_sources.csv` (`country_code,law_name,field,source_id,confidence,checked`) apunta a ella. El `source_id` son los primeros 10 dígitos hexadecimales del SHA-1 de la URL: dos personas que añaden fuentes a la vez no eligen nunca el mismo id para URL distintas (no hay contador que choque al fusionar), y un enlace muerto se arregla en una fila. En memoria una fuente sigue teniendo `url`: `loadSources()` y `writeSources()` de `js/dataset.js` traducen entre los dos archivos, y la validación falla si un id no es el de su URL, si una URL está dos veces o si nadie la usa. Los módulos PHP (`php/cache-texts.php`, `php/importer.php`, `php/database-check.php`) resuelven el id con `source_urls.csv`.

## Tamaño y estructura del código

Los archivos de código se mantienen en unas 100 líneas o menos. La carpeta se reparte así:

- `js/`: los núcleos de JavaScript. Cada `js/<nombre>.js` es un punto de entrada chico que reúne lo que vive en
  `js/<nombre>/` (`dataset/`, `verify/`, `check-links/`, `apply-research/`, `record-changes/`, `importer-tests/`).
- `php/`: los núcleos de PHP (`cache-texts/`, `html-to-text/`, `database-check/` e `importer/`, esta última con
  traits). Mismo patrón: `php/<nombre>.php` reúne lo de `php/<nombre>/`.
- `web/`: la fuente de lo que `app/` y `api/` tienen igual en los dos módulos (`copiar-web.js` lo copia); `plantillas/`: la de su `app/index.html`.
- `data/`: datos estáticos (`hosts-that-refuse-runners.txt`).
- `tests/`: las pruebas compartidas, sus ayudas (`tests/helpers/`) y las páginas de mentira que usan (`tests/fixtures/`).
- `_Garbage/`: lo que los tres proyectos tenían sin uso, guardado como referencia; nada lo carga (ver su `README.md`).
- En la raíz quedan `comprobar-copias.js` y `copiar-web.js` (con sus pruebas), `cli-args.test.js`, `csv-php.test.js`, `check-memberships.test.js`, `unconfirmed.test.js` y `robots-parse.test.js`, para que el glob
  `leyes-comunes/*.test.js` de la CI los encuentre.

Los envoltorios que deben ser idénticos en los dos módulos están en la lista de `comprobar-copias.js`.
