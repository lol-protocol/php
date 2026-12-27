# 🧽 Cambios del pulido de phone-directory

Todo es de la carpeta `phone-directory/`. Verificado en Ubuntu 24.04.5 con PHP 8.3.6, Python 3.11 y Java 21.

## 🐞 Hallazgos corregidos
- ✅ C1 · `README.md` · avisa de que `defamatory-content-review/` va **al lado** de `phone-directory/`: copiar solo una carpeta rompía `composer install`. No se tocó `composer.json`.
- ✅ C2 · `.gitignore` (nuevo) · ignora `*.sqlite`, `*.sqlite3`, `*.sqlite-journal`, `*.db` y `.env`: `bin/phonedir` crea `phonedirectory.sqlite` con datos de personas en la carpeta donde se corre.
- ✅ C3 · `bin/phonedir` · lee `PHONEDIR_DSN`, `PHONEDIR_USER` y `PHONEDIR_PASSWORD` del entorno (la opción de la línea de comandos manda). Antes la clave solo iba en `--password=` y quedaba en el historial y en `ps`.
- ✅ C3 · `.env.ejemplo` (nuevo) · modelo con `<<COMPLETAR_PHONEDIR_USER>>` y `<<COMPLETAR_PHONEDIR_PASSWORD>>`.
- ✅ C3 · `tests/PhoneDirectory/CliEntornoTest.php` (nuevo) · 3 pruebas: el DSN del entorno se usa, la opción manda sobre el entorno y sin ninguno se usa el archivo por omisión. Sin el cambio de `bin/phonedir` fallan.
- ✅ C4 · `README.md` · el `apt install` de Ubuntu 24.04 (`php8.3-cli php8.3-mbstring php8.3-sqlite3 unzip`): `php8.3-cli` no trae mbstring ni SQLite.
- ✅ C5 · `.gitattributes` (nuevo) · saltos de línea LF siempre, para que una copia desde Windows no rompa los shebang.
- ✅ C6 · `bin/generar-corpus-paridad.php` · pasa a ejecutable (modo 755), como sus hermanos con shebang. Solo cambia el permiso.
- ✅ C7 · `README.md` · la ruta completa de `tests/fixtures/parser-paridad-entradas.json`.

## 📝 Opcionales
- ✅ D1 · `00-LEEME.md` · pasos de Windows al VPS, cortos y con emojis.
- ✅ D2 · `00-CONTEXTO_IA.md` · stack, arquitectura, decisiones, dependencias y comandos, para otra IA.
- ✅ D3 · `despliegue/desplegar-vps.sh` · sin argumentos solo simula; con `--aplicar` ejecuta; respalda antes de copiar; copia las dos carpetas; nunca usa `rsync --delete`; no se conecta en simulación.
- ✅ D4 · `02-PENDIENTES.md` · lo que queda, con prioridad.

## 🧪 Verificado
- phpunit 574 pruebas OK (571 + 3 nuevas); evaluación 95 de 95; listas de palabras y corpus de paridad al día; PHPStan sin errores; Python y Java OK.
- `desplegar-vps.sh`: simula sin tocar nada, rechaza `--aplicar` si faltan datos del VPS y rechaza argumentos desconocidos.
- Archivos nuevos: tabs, comentarios en español, menos de 100 líneas, helpers con prefijo `_`, sin librerías externas.

## ❓ Sin verificar
- Ubuntu 26.04 y PHP 8.5 (no están disponibles aquí).
- Copiar desde un Windows real con `core.autocrlf` (C5 no se reprodujo).
- `desplegar-vps.sh --aplicar` contra un VPS real: faltan host, usuario y ruta. Tampoco pude verificar aquí los paquetes de apt de `composer` y `rsync`.

## 🧱 Revisión y modularización (ronda 2)
- ✅ R1 · `bin/phonedir` (531 líneas) pasa a un despachador de 15 líneas; los comandos viven en `src/PhoneDirectory/Cli/` (11 clases de 8 a 107 líneas). Una sola `Options` arma la conexión, la privacidad y los números (antes se repetían tres veces el DSN/usuario/clave y dos el parseo del id). La salida es idéntica byte a byte (ayuda y comando desconocido comparados con el script anterior).
- 🐞 R2 · `phonedir link` sobre una base sin tabla mostraba `SQLSTATE… no such table`: `PhoneDirectoryManagerV2::getNaturalDatabase()` y `getJuridicalDatabase()` devolvían la base sin conectar ni crear la tabla. Ahora la devuelven lista, como el resto de los métodos; `link` sobre una base vacía dice «0 enlace(s) propuesto(s)».
- 🐞 R3 · `--min-score=abc` se tomaba por 0 y enlazaba todo; ahora exige un número entre 0 y 1.
- 🐞 R4 · `--desde=abc`, `--limite=abc` y `--year-from`/`--year-to=abc` se tomaban por 0 sin avisar; ahora fallan con «tiene que ser un número entero».
- 🐞 R5 · `--dsn` (o `--user`, `--password`) sin valor tapaba lo que decía el entorno; ahora cuenta como ausente y se usa `PHONEDIR_*`.
- ♻️ R6 · `PhoneDirectoryManagerV2`: los dos `ensure…Ready()` y sus 20 llamadas pasan a dos accesores (`natural()` y `juridical()`) que devuelven la base lista; 398 → 362 líneas.
- 🧪 R7 · 10 pruebas nuevas (`CliTest` y `CliEntornoTest`); fallan con el script anterior. phpunit 584 OK, PHPStan sin errores, evaluación 95 de 95, Python y Java OK.

## 🧱 Revisión y modularización (ronda 3: capa de base de datos)
- ♻️ B1 · Lo que repetían `PhoneDirectoryPDODatabase` y `JuridicalEntityPDODatabase` sube a `EntityPDODatabase`: `count()`, `clear()`, `requireOwner()`, `checkedEvidence()` (vacía o de más de 1000 caracteres) y `updateColumns()` (el UPDATE de las marcas). `markPublishable`/`clearPublishable` pasan de 25 a 6 líneas.
- ♻️ B2 · `PhoneDirectoryPDODatabase` (516 → 269 líneas) reparte tres piezas en traits de `Database/`: `DeathMarks` (marcar/quitar fallecimiento), `VisibleEntries` (lo que ve cada lector, parientes vivos) y `EntryRows` (fila ↔ entrada y parámetros SQL). Sin cambios de comportamiento: las mismas 584 pruebas pasan sin tocarlas.

## 🧱 Revisión y modularización (ronda 4: parsers)
- 🐞 P1 · `PhoneDirectoryParser::parseContent()` llamado dos veces devolvía las entradas (y dejaba los errores) del texto anterior sumados a las nuevas; `parseFile()` y el parser multilingüe sí partían de cero. Ahora `parseContent()` también (prueba nueva, falla antes del arreglo).
- ♻️ P2 · `RecordFinalizer` (nuevo): convierte un registro en persona, negocio o error de parsing; `MultiLanguagePhoneDirectoryParser` baja de 378 a 297 líneas. El parser multilingüe además saca `singleLineRecord()` del bucle de lectura.
- ♻️ P3 · `BatchedEntries` (trait): el tamaño de lote y el corte en lotes, que estaban copiados en los dos parsers.

## 🧱 Revisión y modularización (ronda 5: los archivos que quedaban)
- ♻️ M1 · `SingleLineEntrySplitter` (246 → 99 líneas) reparte sus dos estrategias en `FieldSplitter` (por campos, ahora en pasos con nombre) y `DigitBoundarySplitter` (por la primera cifra), y sus utilidades en `LineText`. Mismo comportamiento: corpus de paridad, Python y Java sin cambios.
- ♻️ M2 · `WordListSync` (241 → 105 líneas): el texto de las regiones generadas pasa a `PhpWordLists`, `PythonWordLists` y `JavaWordLists`. `generar-palabras.php --comprobar` sigue al día (salida idéntica byte a byte).
- ♻️ M3 · `JuridicalEntityPDODatabase` (340 → 250 líneas) saca `PublishableMarks` y `BusinessRows`, como `PhoneDirectoryPDODatabase` sacó `DeathMarks` y `EntryRows`.
- ♻️ M4 · `Privacy`: `tooRecent()` y `catalogDirectories()` sustituyen tres comprobaciones del año y dos bucles casi iguales; las reglas de privacidad no cambian.

## 🧽 Pulido (ronda 4: dependencias y documentos)
- ✅ C1 · `composer.json` y `composer.lock` · exige `ext-mbstring` y `ext-pdo`: en Ubuntu 24.04 `php8.3-cli` no trae `mbstring`, y `composer install` pasaba para fallar después, al usar el parser. El lock se regeneró: cambian su `content-hash`, las extensiones de la plataforma y el `require` del paquete `defamatory-content-review` (el lock llevaba `ext-ctype` y `ext-mbstring` sin registrar). No se tocó nada más del lock.
- ✅ D2 · `00-CONTEXTO_IA.md` · al día con #928 y #948: `LanguageDetector`, `BusinessTypeDetector`, los traits de `EntityPDODatabase`, `data/directorios.php`, dónde se escriben las listas generadas y las extensiones que exige `composer.json`.
- ✅ D4 · `02-PENDIENTES.md` · se quita «cerrar el PR #806» (ya está cerrado), se aclara que la rama sobrante se borra a mano y se anotan las bases de la raíz, los puertos y el `ManagerV2` que se dejó como está.
- ➖ D1 · `00-LEEME.md` · sin cambios: sigue vigente. ➖ D3 · `despliegue/desplegar-vps.sh` · sin cambios: ya simula sin argumentos, `--aplicar` ejecuta y se detiene si faltan datos, respalda antes de copiar y nunca usa `rsync --delete` (comprobado).
- 🧪 phpunit 584 OK, PHPStan 2.1 sin errores, `composer validate` válido.

## 🧱 Ordenar las dos bases (ronda 5)
- ♻️ `PhoneDirectoryPDODatabase` y `JuridicalEntityPDODatabase` pasan de la raíz de `src/PhoneDirectory/` a `src/PhoneDirectory/Database/` (espacio de nombres `PhoneDirectory\Database`), junto a `EntityPDODatabase` y sus traits.
- 🔁 Los nombres viejos (`PhoneDirectory\PhoneDirectoryPDODatabase` y `PhoneDirectory\JuridicalEntityPDODatabase`) siguen funcionando como alias `@deprecated` (dos archivos de una línea con `class_alias`): no se rompe a quien los use. Con `composer dump-autoload --classmap-authoritative` los alias no se cargan.
- 🧪 `MovedDatabaseNamesTest` (2 pruebas): el alias da una instancia de la clase nueva y las clases nuevas viven en `Database`. Se actualizaron los `use` de `src/`, `tests/`, `bin/`, `examples/` y el README.

## 🧩 Módulos y helpers de hasta 100 líneas (ronda 6)
- ♻️ Ningún archivo de `src/`, `bin/` ni `examples/` pasa de 100 líneas de código (sin vacías ni comentarios): se modulariza en cosas con un solo propósito, sin cambiar la API pública.
- 🧰 Helpers nuevos: `ReadyDatabase` (conecta y crea la tabla una vez), `LinkText` (normalización de texto del enlazador), `ColumnTypes`, `NameWords` y `GivenNameLists` (datos), `AbbreviationStreets`, las tablas SQL en `Database/Tables/`.
- 🧰 Traits nuevos: `FileImport`, `NaturalPeopleOperations`, `JuridicalEntitiesOperations` (manager); `LanguageParsing`, `RecordStreaming`, `SingleLanguageParsing`, `SingleLanguageStreaming` (parsers); `RowQueries`, `BatchInserts`, `EvidenceMarks`, `EntryFinders`, `BusinessFinders` (bases); `DirectoryRecord`, `NameTitles`, `NameAccessors`, `EntryNameDelegates`, `EntryAddressDelegates` (entidades); `PrivacyCatalog`, `PrivacyFilters`.
- ♻️ DRY: `AbstractPDODatabase::connection()` y `dialect()` reemplazan `ensureConnection()`; `SearchCriteria::queryContaining()` reemplaza cuatro búsquedas casi iguales; `examples/_ayudas_multilingue.php` saca la salida repetida del ejemplo.
- 🧪 `FileSizeLimitTest` vigila el límite; phpunit 697 OK, PHPStan 2.1 nivel 8 sin errores.

## 🧪 Tests de hasta 100 líneas (ronda 7)
- ♻️ Los 17 archivos de test que pasaban de 100 líneas se parten por tema (`PhoneDirectoryDatabaseTest` → `…CrudTest`, `…ChangesTest`, `…FindersTest`, `…CriteriaTest`, etc.): mismas 697 pruebas de antes (el total sube por los casos de `FileSizeLimitTest`).
- 🧰 Lo que comparten los archivos de cada grupo (el `setUp`, las propiedades, las constantes y los ayudantes) va a una clase abstracta `…Case` (`PhoneDirectoryDatabaseCase`, `CliCase`, `PrivacyDatabaseCase`, `CrossDatabaseCase`…); lo que usa un solo archivo se queda en él. `CrossDatabaseCase::databases()` sigue siendo el proveedor de datos que usan `PaginationTest`, `PublishableMarkTest` y los `PrivacyDatabase*Test`.
- 🧪 `FileSizeLimitTest` ahora vigila también `tests/`.

## 🔤 Un solo lugar para revisar UTF-8 (ronda 8)
- ♻️ `Utf8::valid()` reemplaza 15 llamadas a `mb_check_encoding($x, 'UTF-8')` repetidas en el parser, `PersonName`, `GivenNames` y `TextFolding`; `Utf8::allValid()` reemplaza el mismo bucle («todo texto del registro es UTF-8») que tenían `RecordFinalizer` y `SingleLanguageStreaming`. Mismo comportamiento.
- 🧪 `Utf8Test` (3 pruebas). phpunit 795 OK, PHPStan 2.1 nivel 8 sin errores.

## 📂 Una sola comprobación de archivo (ronda 9)
- ♻️ `LineReader::assertReadable()` reemplaza las cuatro comprobaciones «existe / se puede leer» copiadas en `LanguageParsing` y `SingleLanguageParsing` (`parseFile` y `parseFileInBatches` de cada uno). El parser multilingüe ahora también avisa al llamar, y no al leer la primera línea, si el archivo no se puede leer.
- 🧪 `LineReaderTest` (2 pruebas).

## 🗃️ Un solo `insert` (ronda 10)
- ♻️ `BatchInserts::insertRow()` reemplaza el «preparar, ejecutar y validar el id» que copiaban `insert()` de `PhoneDirectoryPDODatabase` y de `JuridicalEntityPDODatabase`. Mismo comportamiento; las pruebas de las bases ya lo cubren.

## 🔠 Palabras en un solo lugar (ronda 11)
- ♻️ `Words::split()` reemplaza cuatro `preg_split('/\s+/u', …)` copiados (`PersonName::splitWords`, `SingleLineEntrySplitter`, `SurnameKeys`); `Words::title()`, las dos copias de `mb_convert_case(mb_strtolower(…), MB_CASE_TITLE)` (`PersonName`, `NameTitles`). Mismo comportamiento.
- 🧪 `WordsTest` (3 pruebas).

## ✅ Un solo validador de «no vacío» (ronda 12)
- ♻️ `PhoneDirectoryEntry` y `PersonName` usan `InputValidator::validateNotEmpty()` en vez de repetir `trim(...) === ''` + `throw` tres veces («Full name» dos y «Street» una). Los mensajes y la excepción no cambian.

## 🔁 Una sola transacción (ronda 13)
- ♻️ `Transactions::inTransaction()` reemplaza el «abrir transacción, confirmar, deshacer sin ocultar el error original y lanzar `DatabaseException`» que copiaban `BatchInserts` y `ColumnBackfill`. Mismos mensajes y misma excepción previa; las pruebas de reversión de lotes ya lo cubren.

## ✂️ Un solo recorrido de las líneas (ronda 14)
- ♻️ `Parser/LineBlocks::split()` reemplaza el bucle que copiaban `SingleLanguageStreaming` y `RecordStreaming` (bufer de líneas, número de la primera línea, separadores, registro de una línea que cierra el bloque abierto). Cada parser le pasa solo qué línea separa y cómo se lee un registro de una línea, y procesa lo que sale. El orden de las entradas y los errores no cambia: las 804 pruebas anteriores pasan igual.
- 🧪 `LineBlocksTest`: 4 pruebas (separadores y líneas en blanco, registro de una línea que cierra el bloque, número de la primera línea, nada que partir). PHPStan nivel 8 limpio.

## 🔬 PHPStan nivel 9 (ronda 15)
- ♻️ `Database/RowValues` lee las filas de PDO (`mixed`) con tipo: `string()`, `nullableString()`, `int()`, `nullableInt()`, `dateTime()` y `fetched()`. `BusinessRows`, `EntryRows`, `DeathMarks`, `PublishableMarks` y `RowQueries` lo usan en vez de `(int) $row[...]` y `isset(...) ? (string) ... : null`. Una columna NULL o ausente se lee igual que antes; `'0'` y `''` siguen siendo valores.
- ♻️ `SqlDialect` comprueba que el nombre del driver sea texto antes de usarlo; los `@return` de `tableColumns()` y `buildSearchWhere()` y los `@param` de los ejemplos dicen su forma exacta.
- ⚙️ `phpstan.neon.dist` sube de nivel 8 a 9 (de 44 errores a 0).
- 🧪 `RowValuesTest`: 5 pruebas. phpunit 817 OK (812 + 5), PHPStan nivel 9 sin errores.

## 🧹 Nombres y repeticiones de `Database/` (ronda 16)
- ♻️ `SearchCriteria::searchShown()` reemplaza el cuerpo que copiaban los dos `search()` («armar el WHERE; si no hay criterios, `getAll()`; si no, `queryShown()`»).
- ♻️ `BusinessFinders::findByPhone()` usa `queryShown()` como el de personas, en vez de su SQL propio con `juridical_entities` escrito a mano.
- 🏷️ `EntryRows::rowToEntry()` pasa a llamarse `rowToEntity()` (es el método que pide `EntityPDODatabase`) y desaparece el envoltorio de `PhoneDirectoryPDODatabase` que solo lo llamaba; `BusinessRows::entityParams()` pasa a `businessParams()`, simétrico a `entryParams()`.
- 🧽 Siete `@phpstan-import-type` que ya nadie usaba (`Row`, `SqlParams`, `ParseError`) fuera.
- 🐞 `NameAccessors::getFormattedName()` y `RecordFinalizer::isJuridical()` usaban `empty()`, que trata `"0"` como vacío (el mismo problema que ya se corrigió en `RecordFinalizer` por los puertos); ahora comparan con `''`.
- 🧪 Sin pruebas nuevas: las 817 existentes cubren la búsqueda, el teléfono y el nombre. PHPStan nivel 9 limpio.

## 🔎 Un solo `findByPhone` y un nombre más justo (ronda 17)
- ♻️ `RowQueries::findByPhone()` reemplaza los dos `findByPhone()` que copiaban `EntryFinders` y `BusinessFinders` (rama del dueño con `findOneByPhone()`, rama del visitante con `queryShown()` ordenado por `id`). Mismo comportamiento.
- 🏷️ `Cli/EntryId` pasa a `Cli/EntityId`: lo usan `deceased` (personas) y `publishable` (empresas), así que «entrada» le quedaba corto.
- 🧪 Sin pruebas nuevas: las de teléfono y las del CLI ya cubren los dos caminos. phpunit 817 OK, PHPStan nivel 9 limpio.

## 🧭 Referencias al día (ronda 18)
- 📝 `docs/ERRORES_ENCONTRADOS.md` nombraba 13 pruebas por clases que ya no existen (`PotentialErrorsTest`, `RecordLinkerTest`, `PhoneDirectoryDatabaseTest`, `JuridicalEntityDatabaseTest`, `MultiLanguagePhoneDirectoryParserTest`) porque se partieron por tema. Ahora apunta a la clase donde vive cada método (`PotentialErrorsParsingTest`, `PotentialErrorsDatabaseTest`, `RecordLinkerOrderingTest`…), y el comando para correrlas lista las dos clases de `PotentialErrors`.
- 🗂️ `manifiesto.tsv` de la carpeta regenerado con `.github/scripts/manifiesto.py` (le faltaban los archivos de las rondas 15 a 17: `RowValues`, `RowValuesTest`, `EntityId`).
- 🔍 Revisados sin hallazgos: identificadores y métodos citados en los `.md` (todos existen), rutas citadas, `php -l` de todo, puerto de Python (36 pruebas OK), duplicados entre helpers de pruebas.

## ☕ Puerto a Java sin avisos (ronda 19)
- 🏷️ `LineFacts` (un `record`) vivía al final de `StreetRules.java`: `javac -Xlint:all` avisaba 4 veces que una clase auxiliar se usaba fuera de su archivo. Pasa a su propio `LineFacts.java`, como el resto del puerto (una clase por archivo). La CI ya compila `*.java`, así que no hizo falta tocar el workflow.
- 🧽 El único otro aviso (`unchecked` en el `main` de demostración de `PhoneDirectoryParser`) queda anotado con `@SuppressWarnings("unchecked")` y el porqué. `javac -Xlint:all` sale limpio.
- 🔍 Revisados sin hallazgos: imports sin uso en el puerto de Python, `bash -n` de `despliegue/desplegar-vps.sh`, y las pruebas del puerto de Java (`All Java port checks passed`).

## 🔤 Una sola alternancia de palabras (ronda 20)
- ♻️ `Parser/RegexAlternation::of()` reemplaza el `implode('|', array_map(fn($m) => preg_quote($m, '/'), ...))` que copiaban `LanguageDetector`, `BusinessTypeDetector` y `StreetRules` (tres veces: marcadores, sufijos y abreviaturas). En `StreetRules` los sufijos ya llegan como texto, y `if ($suffixes)` pasa a `!== ''`. Los patrones salen idénticos: evaluación 103 de 103 y corpus de paridad sin cambios.
- 🧪 `RegexAlternationTest`: 3 pruebas (unión, vacío y que lo escapado solo calza consigo mismo). phpunit 819 → 822 OK, PHPStan nivel 9 limpio, puerto de Python OK.

## 🏷️ Código sin uso marcado y pendientes al día (ronda 21)
- 🏷️ `RowQueries::findMany()` y `RowQueries::getAllOrdered()` no los llama nadie y devuelven todas las filas sin pasar por el filtro de privacidad (los buscadores usan `queryShown()`). Se marcan `@deprecated` (desde 2026-12, con el porqué) y se dejan donde están, como pide el repositorio.
- 📝 `02-PENDIENTES.md` tenía dos cifras viejas: los archivos del puerto Java que superan 100 líneas (ahora cuatro, y `StreetRules.java` mide 161 desde que `LineFacts` salió) y el tamaño de `PhoneDirectoryManagerV2` (120 líneas, que delega en tres traits, no 362).
- 🔍 Revisados sin hallazgos: constantes sin uso (ninguna) y el resto de los métodos sin llamadas, que son API pública del gestor y de la configuración.

## 🔚 Un salto de línea final ya no pasa por válido (ronda 22)
- 🐞 `InputValidator::validateCountryCode()` aceptaba `"CL\n"` y lo guardaba así (en PHP, `$` deja pasar un salto de línea final). Ahora usa `\z` y lo rechaza, como ya hacían los puertos de Python y Java. `Options::integer()` tenía el mismo descuido.
- 🧪 2 pruebas nuevas, que fallan sin el arreglo. phpunit 822 → 824 OK, PHPStan nivel 9 limpio.

## 🔤 Las letras de otros alfabetos latinos ya no se pierden en las claves de búsqueda (ronda 23)
- 🐞 `SurnameKeys::soundex()` borraba las letras que `AccentFolding` no conoce: «Șerban» daba E615 y «Serban», S615, así que no se encontraban entre sí (igual con «Țurcanu», «Ķēniņš» o «Ŵyn»). `TextFolding` añade las 62 que faltaban, y `SurnameKeys` y `LinkText` pasan por ahí en vez de repetir el plegado. No se tocan las listas de `defamatory-content-review/`.
- 🐞 El recálculo de `createTable()` no leía el idioma de la fila y borraba su clave por idioma (la que une Valdez y Baldez).
- 📝 `README.md`: cómo poner al día las claves de una base ya creada.
- 🧪 7 pruebas nuevas, que fallan sin el arreglo. phpunit 824 → 831 OK, PHPStan nivel 9 limpio.

## 🩹 Fallos que cambiaban o borraban datos sin avisar (ronda 24)
- 🐞 `processFile(clearExisting: true)` y `phonedir import --clear` vaciaban las tablas antes de comprobar el archivo, el idioma y el lote: `--language=xx --clear` daba error y dejaba la base vacía. Ahora se comprueba primero.
- 🐞 El recálculo de claves de `createTable()` leía `full_name` en vez de `raw_name`: sin idioma, «GARCÍA LÓPEZ, Juan» pasaba a indexarse por «López». El `README.md` dice cómo volver a recalcular.
- 🐞 `findByPhone()` del propietario no tenía `ORDER BY`: con un número repetido, PostgreSQL podía dar otra entrada que la que ve el visitante.
- 🐞 `findBySurnameSound('Valdez', 'ES')` perdía la clave del idioma por venir en mayúsculas. `GeoLocation` omitía una ciudad o zona «0».
- 🐞 CLI: `catalog list` ignoraba `--country` si había años; `link` repetía los enlaces de un id repetido; `deceased` y `publishable` daban un error de SQL en una base nueva.
- 🚨 CLI: una opción desconocida, `--clear` o `--publico` con valor, un `--type` que no existe y un subcomando de `catalog` desconocido ahora fallan con un aviso. Antes `--publco` mostraba la vista del propietario y `--clear=no` vaciaba las tablas.
- 🏷️ `LanguageParsing` → `MultiLanguageParsing` y `RecordStreaming` → `MultiLanguageStreaming`, simétricos a `SingleLanguage…`; `processBuffer()` → `blockEntries()`; `SQL_BACKFILL_NOT_NULL_ERROR` → `ERROR_BACKFILL_QUERY_FAILED` (el viejo sigue como `@deprecated`). El CLI dice «Registros leídos» donde decía «Líneas parseadas», que no eran líneas.
- ♻️ `RowQueries::changeRow()` reemplaza el «preparar, ejecutar, ¿cambió alguna fila?» de los dos `update()` y de `deleteById()`; el recálculo usa `rowToEntity()`; `LineBlocks::isSeparator()` reúne la expresión que copiaban los dos parsers; `finalizeEntry()` devuelve la entrada y desaparecen los dos `entriesSoFar()` y `$pending`.
- 🧪 Pruebas nuevas para cada fallo, que fallan sin el arreglo. PHPStan nivel 9 limpio.

## 🧩 Menos código repetido (ronda 22)
- ♻️ `Parser/ParseResults` (trait genérico) reúne lo que `PhoneDirectoryParser` y `MultiLanguagePhoneDirectoryParser` copiaban: las propiedades `entries` y `parseErrors`, `getEntries()`, `getErrors()`, los dos contadores y `reset()`. Cada parser dice sus tipos con `@use ParseResults<Entrada, Error>` (los errores de uno llevan `language` y los del otro no). El multilingüe amplía `reset()` con `detectedLanguage` mediante `reset as private clearResults`.
- ♻️ `Database/Tables/TimestampColumns` guarda las tres columnas de fecha (`record_date`, `created_at`, `updated_at`) que repetían `PhoneDirectoryTable` y `JuridicalEntitiesTable`; ambas las incluyen con `...TimestampColumns::COLUMNS` y el orden de las columnas no cambia.
- ♻️ `LineBlocks::split()` cerraba el bloque abierto en dos sitios idénticos (línea en blanco o separador, y registro de una línea); ahora lo hace en uno.
- 🔍 Tras fusionar #1460 comprobé que la otra sesión ya había unificado los `update()` de las dos bases (`changeRow`), así que no repetí esa mejora.
- 🧪 Sin pruebas nuevas: las 848 existentes cubren los dos parsers, las tablas y el corte de bloques. PHPStan nivel 9 limpio, evaluación del parser 103 de 103.

## 🧬 Repeticiones de estructura, no solo de texto (ronda 25)
- ♻️ Un solo ayudante para lo que se repetía con otros nombres: `PrivacyFilters::keep()` (filtrar personas y empresas), `VisibleEntries::placeholders()` (las dos listas `NOT IN`), `StreetFallback::matching()` (las tres formas de calle), `RegexAlternation::wholeWords()` (palabra completa), `PhoneDirectoryCatalog::where()`, `LinkText::phone()`, `Formatter::optional()` y `DirectoryRecord::recordDateText()`.
- ♻️ `delete()` sube a `EntityPDODatabase`; `getStatistics()` del catálogo usa sus propias listas de países y años; `PhonePattern` y `RecordFinalizer` usan `LineText::hasLetter()`.
- ♻️ `BatchedEntries` declara su tipo con `@use` y desaparece `parsedBatches()`, la copia de `inBatches()` que solo existía para PHPStan.
- 🧪 `TestDatabases` reúne la base vacía (4 copias) y la tabla de la primera versión (3), y `assertEachIsOne()`, el bucle de «persona o empresa» (5). Una prueba nueva para `wholeWords()`. Mismo comportamiento.

## 📄 Archivos guardados con editores de Windows (ronda 26)
- 🐞 La marca BOM de un archivo «UTF-8 con BOM» quedaba pegada al primer apellido, y buscarlo por nombre no lo encontraba. `LineReader` la quita, y el puerto de Python también (el de Java recibe el texto, no el archivo).
- 🐞 Un archivo UTF-16 («Unicode» en el Bloc de notas) se importaba como basura con nulos y el programa decía que había insertado personas. Ahora se rechaza y dice que se guarde como UTF-8.
- 🧪 3 pruebas nuevas de PHP y 1 de Python, que fallan sin el arreglo. PHPStan nivel 9 limpio.

## 🧩 Pruebas con menos repetición e informe de prescindibles (ronda 24)
- ♻️ `CliCase::assertCliRejects()` reemplaza el bloque de cuatro comprobaciones («sale con 1, dice el porqué en stderr, nada en stdout») que copiaban `CliArgumentsTest` y `CliOptionsTest`.
- ♻️ `TestDatabases::freshPeopleDatabase()` y `freshBusinessDatabase()` reemplazan las tres líneas «vaciar, abrir la base, crear la tabla» que repetía seis veces `CrossDatabaseSearchTest`; salen tres `use` que ya no hacían falta.
- 📋 `02-PENDIENTES.md` suma «Candidatos a prescindibles»: qué código, qué documentos y qué parte del puerto de Python no tiene uso o se solapa, con líneas y qué se pierde al quitarlo. Es solo un informe: no se borró nada.
- 🧪 Sin pruebas nuevas: las 853 existentes cubren los dos cambios de pruebas. PHPStan nivel 9 limpio.

## 📈 Cifras de rendimiento rehechas (ronda 25)
- 📝 `docs/ESTIMATES_AND_SCALABILITY.md`: la tabla de la sección 1 se midió de nuevo con `php bin/benchmark.php 100000` y `300000` (PHP 8.3.6, 4 núcleos). Parseo: ~30 500 y ~25 100 entradas/s (antes ~39 000 y ~29 000, medidas con PHP 8.4); inserción por lotes: ~38 200 y ~36 400 filas/s; memoria pico y tamaño por fila casi iguales (182 y 544 MB; 337 y 339 bytes). La velocidad de extremo a extremo de la sección 3 pasa de ~16 000 a ~17 000 entradas/s, y los tiempos de los escenarios siguen redondeando igual.
- 📋 `02-PENDIENTES.md`: anota la decisión de conservar los métodos sin llamadas, los alias y `ParserConfig`.

## ✂️ Archivos largos partidos (ronda 26)
- ✂️ `PhoneDirectoryCatalog` (155 → 107 líneas) cede sus estadísticas y las listas de países y años al trait `CatalogSummary` (62). La API pública no cambia.
- ✂️ `SqlDialect` (132 → 64) cede la creación de la tabla y de los índices al trait `SchemaBuilding` (84). Quedan en la clase la conexión y las condiciones de búsqueda.
- ✂️ `PhonePattern` (147 → 131) cede la tabla de formatos por idioma a `PhoneFormats` (26, solo datos). El puerto Java mantiene su propia copia, como antes.
- 🧪 Sin pruebas nuevas: movimientos puros, cubiertos por las 855 existentes, el corpus de paridad (al día) y la evaluación del parser (103 de 103). PHPStan nivel 9 limpio.
- ⏳ Siguen sobre 100 líneas, por orden: `StreetRules` (157), `FieldSplitter` (137), `Privacy` (135, casi la mitad es documentación), `RecordLinker` (134), `PhoneDirectoryEntry` (128), `Cli/Options` (126), `ParserEvaluation` (125), `MultiLanguageStreaming` (125) y `JuridicalEntity` (124). `StreetRules` guarda sus palabras en una región que genera `bin/generar-palabras.php` (y la repiten los puertos), así que partirla pide cambiar también `WordListSync`.

## ✂️ Más archivos largos partidos (ronda 27)
- ✂️ `Cli/Options` (126 → 70) cede las lecturas (`get`, `integer`, `connection`, `privacy`) al trait `Cli/OptionReaders` (69). Options queda con el análisis de la línea.
- ✂️ `Parser/FieldSplitter` (137 → 94) cede los tres arreglos de comas mal puestas al trait `FieldRepairs` (55).
- ✂️ `RecordLinker` (134 → 80) cede la comparación de dos entradas al trait `LinkScoring` (69). Los pesos `WEIGHT_*` se quedan en `RecordLinker`: una constante dentro de un trait pide PHP 8.2 y el módulo llega a PHP 8.1 (la CI lo prueba en 8.1 a 8.4).
- 🧪 Sin pruebas nuevas: movimientos puros, cubiertos por las 858 existentes, el corpus de paridad (al día) y la evaluación del parser (103 de 103). PHPStan nivel 9 limpio.
- ⏳ Siguen sobre 100 líneas: `StreetRules` (157, pide tocar `WordListSync`), `PhonePattern` (131), `Privacy` (135, casi la mitad es documentación), `PhoneDirectoryEntry` (128), `ParserEvaluation` (125), `MultiLanguageStreaming` (125), `JuridicalEntity` (124) y unos pocos más.

## 🧽 Pulido de cierre (ronda 28)
- ✅ C1 · `src/PhoneDirectory/SqlDialect.php` · `connect()` ya no lee `\PDO::MYSQL_ATTR_FOUND_ROWS` a ciegas: `mysqlFoundRowsAttribute()` usa `Pdo\Mysql::ATTR_FOUND_ROWS` cuando existe (PHP 8.4 o más) y la constante vieja solo donde la nueva no existe (8.1 a 8.3), para no tocar la que PHP 8.5 declara obsoleta (Ubuntu 26.04). Sin MySQL cargado devuelve null y no se pide la opción.
- ✅ C1 · `tests/PhoneDirectory/SqlDialectFoundRowsTest.php` (nuevo) · 2 pruebas: la opción se encuentra cuando `pdo_mysql` está cargado, y conectar a SQLite no la pide.
- ⚠️ C2 · `02-PENDIENTES.md` · sigue siendo un hueco de verificación, no un fallo conocido: nadie ha corrido la suite en PHP 8.5 / Ubuntu 26.04. Queda anotado con lo que ya se evitó.
- ✅ D2 · `00-CONTEXTO_IA.md` · suma los traits nuevos (`ParseResults`, `FieldRepairs`, `CatalogSummary`, `SchemaBuilding`, `LinkScoring`, `OptionReaders`), la regla de «sin constantes en un trait» (piso PHP 8.1), los ayudantes (`RowValues`, `RegexAlternation`, `PhoneFormats`, `TimestampColumns`), el conteo de pruebas y cómo se fusiona ahora.
- ✅ D4 · `02-PENDIENTES.md` · cómo regenerar los dos manifiestos y qué archivos de PHP siguen sobre 100 líneas.
- ➖ D1 · `00-LEEME.md` y D3 · `despliegue/desplegar-vps.sh` · sin cambios: ya cumplían.
- 🧪 phpunit 858 → 861 OK, PHPStan nivel 9 limpio.

## 🧬 Repeticiones en las pruebas y en los puertos (ronda 29)
- ♻️ `TemporaryFiles` (trait de pruebas): `temporaryFile()` y `freePath()` crean el archivo o la ruta y los borran al terminar, también si la prueba falla. Reemplazan las copias de «crear, escribir, `try`/`finally`, borrar» de 17 archivos. De paso, las pruebas de la CLI ya no dejan un archivo vacío en la carpeta temporal por cada muestra.
- 🐞 `ExpectedExceptions::assertThrows()` reemplaza diez bloques `try` / `fail()` / `catch`. Dos de ellos atrapaban `\Throwable`, y el fallo de PHPUnit es una `\RuntimeException`: el caso «el archivo no existe» de `parseFileInBatches()` pasaba aunque no se lanzara nada. Ahora se comprueba de verdad (y se cumple).
- ♻️ `CliCase::runOnDatabase()` pone el `--dsn` de la base temporal, que se escribía en cada comando, y `assertCliRejects()` cubre siete pruebas más.
- ♻️ Puerto de Python: `alternation()` y `whole_words()` (`patterns.py`), `StreetFallback._matching()`, `PhoneDirectoryDatabase._find()`, `_reject()` y los campos comunes de personas y empresas en un solo sitio.
- ♻️ Puerto de Java: `StreetRules.alternation()` y `wholeWords()`, `StreetFallback.matching()`, `SingleLineEntrySplitter.firstField()` y `reject()`. Un registro que falla al construirse ahora trae también sus datos (`data`) en el error, como en PHP y Python.
- 🧪 Sin pruebas nuevas ni cambios en `src/`: las 863 existentes, el corpus de paridad y la evaluación (103 de 103) dan lo mismo.

## 🧬 Lo que personas y empresas hacen igual (ronda 30)
- ♻️ `SharedFinders` (trait de `EntityPDODatabase`): `findByStreet()` y `getAll()`, que copiaban `EntryFinders` y `BusinessFinders`; cada base solo dice su `nameColumn()`.
- ♻️ `EvidenceMarks::clearMark()` y `evidenceOf()`: quitar una marca y leer su comprobante, iguales en `DeathMarks` y `PublishableMarks`.
- 🧪 `CommonDatabaseTests` (trait de pruebas): conectar, insertar por lotes, listar, borrar, contar y vaciar se prueban con el mismo código en las dos bases. Los dos `…ChangesTest` se integran en los `…CrudTest`, y la base de personas gana tres pruebas que solo tenía la de empresas.
- ♻️ Pruebas: `onlyEntry()` (leer un texto y exigir un solo registro, 27 veces), `RecordLinkerCase::linked()` y `TestDatabases::peopleDatabase()`.
- 🧪 phpunit 863 → 866 OK con SQLite, PHPStan nivel 9 limpio.

## 🕯️ Quien murió hace menos de 50 años no se muestra
- 🕯️ `Privacy::YEARS_SINCE_DEATH`, el mismo plazo que `url-routing/`: marcar una defunción ya no basta para que un visitante vea la entrada. Se cuentan años completos, porque solo se guarda el año.
- 🕯️ También oculta la entrada de una guía antigua si consta que la persona murió hace poco.
- 💬 `phonedir deceased` dice si la entrada ya se ve o todavía no.

## ⚡ Cruzar dos ediciones, sin repetir trabajo
- ⚡ `LinkCandidate` prepara una vez los textos de cada entrada (nombre, apellido, calle y teléfono). Antes `RecordLinker` los normalizaba de nuevo en cada pareja. Con 20.000 personas inventadas por edición, de 15,5 a 2,3 s, con los mismos 343.142 enlaces en el mismo orden.
- ⚡ El enlace que no llega al puntaje mínimo se descarta antes de crearlo y de buscar los años de sus guías.
- 🧪 phpunit 872 → 875 OK con SQLite, PHPStan nivel 9 limpio.

## 🧬 Reglas que ninguna prueba vigilaba
- 🐞 Dos corridas de las pruebas a la vez se rompían entre sí: las de base de datos compartían un archivo SQLite de nombre fijo, y los ejemplos escribían en rutas fijas. Cada corrida usa ahora las suyas y las borra.
- 🔎 Se rompió `src/` a propósito 702 veces, una por vez: 125 cambios no los detectaba ninguna prueba. Con las pruebas nuevas se detectan 40 más. Casi todos los 85 que quedan dan el mismo resultado, repiten otra validación o son ramas de MySQL o de un archivo ilegible.
- 🧪 Reglas que ahora sí se vigilan: el año límite exacto de una guía del catálogo, una entrada sin guía o sin apellido no se enlaza, un id 0 no se marca, los filtros de personas y empresas del parser, los totales de `bin/evaluate-parser.php`, los extremos de `--min-score`, `--limite` y `--desde`, y el «… y N más» de la importación.
- 🧪 phpunit 875 → 891 OK con SQLite. `src/` no cambia: cumplía todas.

## 🩹 Los fallos conocidos del parser
Los cinco que estaban anotados en `02-PENDIENTES.md`, arreglados igual en PHP, Python y Java:
- 🇵🇹 `R. Augusta 100 - 2.º Esq.` es una calle; `R. SILVA` sigue siendo un nombre. De paso, `R. do Ouro, 12` ya no se toma por un registro entero, que borraba el nombre de la línea anterior.
- 🇬🇧 `RR 2`, `R.F.D. 3, Box 14` y `General Delivery` son direcciones. Antes el registro se perdía.
- 🇫🇷 `Passy 12-34` es un teléfono cuando ocupa toda la línea o el campo; `Avenue Foch 12-14` no.
- 🔤 Letras cirílicas dentro de un teléfono (`555-12З-45б7`) se corrigen como ya se hacía con `l` y `O`.
- 🏠 `12 Oak St; Apt 3` en una sola línea ya no pierde el departamento; tampoco con coma.
- 🧪 La CI prueba también PHP 8.5, y falla si PHP avisa de algo obsoleto. La primera corrida dio cuatro avisos (`null` como clave de una lista en `PersonName` y `SurnameKeys`, y un `setAccessible()` en una prueba), ya corregidos. PHPStan en 8.5 pidió además que los guiones de `bin/` no dependan de `$argv`: ahora usan `Cli\CommandLine::arguments()`. phpunit 891 → 908 OK con SQLite; el conjunto de evaluación pasa de 95 a 103 casos, todos bien.

## 🏠 Direcciones: parientes y empresas
- 🔒 La regla de los parientes de un fallecido ya no distingue mayúsculas ni tildes: `CALLE LUNA 3` y `Calle Luna 3` son la misma dirección. Antes, en SQLite y PostgreSQL, el fallecido se mostraba aunque alguien quizá vivo figurara ahí.
- 🏢 Guardar o editar una empresa sin nombre o sin calle lanza `InvalidArgumentException`; en un lote no se guarda ninguna. Una fila así de antes se sigue leyendo.
- 🧪 phpunit 909 → 914 OK con SQLite.

## 🧽 Pasada del 25-dic-2026
- ✅ C7 · `00-CONTEXTO_IA.md` · quita la cantidad de pruebas: quedaba vieja con cada prueba nueva.

## 🏠 `C/ Luna 3` y `Calle Luna 3` son la misma dirección
- 🔒 La regla de los parientes de un fallecido compara la calle con sus abreviaturas unificadas (`LinkText::streetKey()`), guardada en la columna nueva `street_key`. Una base vieja la recibe sola la próxima vez que corre `createTable()`.
- 🔗 `LinkText` conoce además `Avda.`, `Pza.`, `R.` (rua) y `bd`, también al cruzar guías.

## 📏 Una aclaración sobre «más de 100 líneas» (ronda 29)
- 🔍 La regla del módulo (ronda 6, vigilada por `FileSizeLimitTest`) es de **100 líneas de código**, sin vacías ni comentarios. Las rondas 26 y 27 contaron líneas crudas (con documentación) y partieron `PhoneDirectoryCatalog`, `SqlDialect`, `PhonePattern`, `Options`, `FieldSplitter` y `RecordLinker` sin que la regla lo pidiera. No hizo daño (son movimientos puros, con las pruebas en verde), pero los pendientes decían «siguen sobre 100 líneas» de archivos que ya cumplían.
- 📝 `02-PENDIENTES.md` y `00-CONTEXTO_IA.md` dicen ahora lo cierto: todos los archivos de PHP cumplen; el mayor es `StreetRules` con 95 líneas de código. No se parte nada más.

## 🔒 El mismo teléfono o la misma casa, escritos de otra forma
- ✅ C1 · El teléfono se compara sin signos ni prefijo internacional (`PhoneKey`, columna `phone_key`).
- ✅ C2 · `Av.`, `Ave` y `Avenue` son la misma vía.
- ✅ C3 · También `Hauptstr.`/`Hauptstraße`, `V.`/`Via`, `P.za`/`Piazza`, `Pl.`/`Plaza` y `Cl.`/`Calle`.
- ✅ C4 · «n.º», «núm.» y «de la» no cuentan al comparar direcciones.
- 🗄️ Una base anterior rehace sus claves sola la próxima vez que corre `createTable()`.
- 🧪 phpunit 926 → 948 OK con SQLite.

## 🛡️ Una guarda contra fugas de privacidad por cualquier vía (ronda 30)
- 🔍 Busqué errores con pruebas de azar y no encontré ninguno: el parser con 4.500 textos y 1.500 bytes inválidos, el CLI con 72 combinaciones de argumentos (ningún aviso, traza ni código raro), 19 entradas patológicas de hasta 60 000 bytes (ninguna tarda más de un segundo: no hay retroceso catastrófico en las expresiones regulares), la paridad de PHP con Python y Java en 3.000 casos nuevos (0 diferencias) y la privacidad con 14 semillas.
- 🧪 `PrivacyInvariantTest` (3 pruebas con semilla fija) deja esa última comprobación como guarda: con datos al azar, nada de lo que un visitante lee, por `getAll()`, cada buscador, `findById()` o teléfono, sale como una entrada que pueda ser de una persona viva, y `count()` coincide con `getAll()`. Si el lector fuera el propietario, la prueba falla (comprobado a mano).
- 🧽 Sin cambios en `src/`. phpunit 948 → 952 OK (3 pruebas nuevas y una más de `FileSizeLimitTest` por el archivo nuevo), PHPStan nivel 9 limpio.

## Las tres versiones del parser dan lo mismo con texto pegado de la web (26-dic-2026)
Encontrado comparando PHP, Python y Java con 60.000 entradas al azar:
- 🐛 PHP dejaba el espacio duro (y otros espacios de Unicode) pegado a nombres y calles, y `parseContent()` dejaba la marca BOM
  en el primer nombre (al leer un archivo ya se quitaba). `Parser/LineSpaces` los trata como lo que son, igual en los puertos.
- 🐛 Python contaba superíndices y fracciones (`²`, `½`) como letras, y usaba dígitos de Unicode donde PHP usa solo ASCII.
- 🐛 Java trataba las letras acentuadas y los dígitos de Unicode como si no fueran letras ni dígitos (`\b`, `\d`).
- 🧪 10 casos nuevos en `tests/fixtures/parser-paridad-entradas.json` y `LineSpacesTest`.
- ❓ Quedan diferencias solo con texto que no aparece en una guía (fracciones o acentos sueltos pegados a una palabra, `İ`):
  unas 3 de 20.000 entradas al azar en Python y unas 110 en Java.


## 🔍 La búsqueda ya no se pierde con blancos o marcas invisibles (ronda 31)
- 🔎 Probé con textos como los que salen de pegar una página, un OCR o un CSV: «Calle  Mayor» (dos espacios), `1<tab>Oak St`, `2<espacio duro>Elm Lane`, «Mar<ancho cero>tín» y «José» descompuesto (e + acento suelto). Guardados así (por la API, no por el parser, que ya iguala los espacios duros), `findByName('martin')`, `findByStreet('calle mayor')` y `findByStreet('2 elm')` no encontraban nada.
- 🐞 `TextFolding::lowerWithoutMarks()` (que usan las columnas de búsqueda sin acentos y la consulta) ahora quita el BOM, el guion blando y los caracteres de ancho cero; quita la marca de acento suelta que sigue a una letra latina (la «й» cirílica conserva su breve); y deja los blancos (tabulador, espacio duro, dobles) en un solo espacio, sin blancos a los lados. Es el mismo camino para lo guardado y lo buscado.
- 📝 `README.md`: una base con textos así guarda las columnas de antes; para ponerlas al día, la misma instrucción de vaciar `full_name_folded` y `business_name_folded`.
- ➖ No se tocó el parser: sus dos espacios seguidos separan columnas a propósito en las líneas de un solo registro.
- 🧪 4 pruebas nuevas (3 de `TextFoldingTest`, 1 de `PhoneDirectoryDatabaseFindersTest`), que fallan sin el arreglo. PHPStan nivel 9 limpio.

## 🧽 Pulido de cierre (ronda 32)
- ✅ C1 · `README.md` y `00-LEEME.md` · el `apt install php8.3-…` es de Ubuntu 24.04; ahora dicen que el número es el de la versión de PHP de la distribución y que en Ubuntu 26.04 se espera `php8.5-…` (sin verificar: no hay un 26.04 aquí).
- ⚠️ C2 · `02-PENDIENTES.md` · sin cambios: nadie ha corrido la suite en un Ubuntu 26.04 real; ya está anotado.
- ✅ D1 · `00-LEEME.md` · la nota de C1 junto al `apt install`.
- ➖ D2 · `00-CONTEXTO_IA.md`, D3 · `despliegue/desplegar-vps.sh` y D4 · `02-PENDIENTES.md` · sin cambios: ya cumplían.
- 🧪 Solo documentación: phpunit 960 OK, PHPStan nivel 9 limpio.
