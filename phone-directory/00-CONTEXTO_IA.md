# Contexto de phone-directory para otra IA

Módulo `phone-directory/` del monorepo `lol-protocol/php`. Lee directorios telefónicos históricos (6 idiomas: es, en, fr, pt, de, it)
y los guarda como registros genealógicos. Escrito en español; responde y documenta en español.

## Stack
- PHP >= 8.1 (la CI prueba 8.1 a 8.5 en ubuntu-24.04), PHPUnit ^10, PHPStan 2.1 más reciente (nivel 9, también sobre `examples/` y `bin/`; las pruebas no entran). Las pruebas usan SQLite.
- PDO con SQLite, MySQL o PostgreSQL. Extensiones: `mbstring` y `pdo` (las dos las exige `composer.json`) y la del motor: `pdo_sqlite`, `pdo_mysql` o `pdo_pgsql`.
- Dependencia local `../defamatory-content-review` (^6.0, repositorio `path` con symlink): debe estar al lado.
- Puertos sin dependencias: Python (`ports/python/phone_directory_parser/`, un paquete con un módulo por pieza; CI con 3.12) y Java (`ports/java`, un archivo por clase en el paquete por omisión; CI con 21).

## Arquitectura (`src/PhoneDirectory/`)
- Lectura: `Parser/MultiLanguagePhoneDirectoryParser` (6 idiomas) y `PhoneDirectoryParser` (inglés). Usan `BlockReader` y
`LineFacts` (bloques), `SingleLineEntrySplitter` (una línea por registro), `StreetRules` y `StreetFallback` (calles),
`PhonePattern` (teléfonos, con correcciones de OCR) y `GivenNames`. El parser multilingüe delega en `LanguageDetector`
(detecta el idioma) y `BusinessTypeDetector` (nombra un negocio).
- Modelo: `Entity/PhoneDirectoryEntry` (persona), `JuridicalEntity` (empresa), `PersonName`, `GeoLocation`.
- Base de datos: `Database/AbstractPDODatabase`, `EntityPDODatabase`, `PhoneDirectoryPDODatabase`,
`JuridicalEntityPDODatabase` (las tres en `PhoneDirectory\Database`; los nombres viejos en `PhoneDirectory\` siguen como alias `@deprecated`), `SqlDialect`. Los traits `DeathMarks`, `VisibleEntries` y `EntryRows` reparten `PhoneDirectoryPDODatabase`;
`PagedQueries`, `ColumnBackfill`, `SearchCriteria`, `EvidenceMarks` y `SharedFinders` (lo que personas y empresas buscan igual) reparten `EntityPDODatabase`. Búsquedas con `limit` y `offset`.
- Ningún archivo de PHP pasa de 100 líneas de código, sin contar vacías ni comentarios (`FileSizeLimitTest`). Varios se partieron en traits por eso: `Parser/ParseResults` (entradas y errores de los dos parsers, genérico), `FieldRepairs`, `CatalogSummary`, `SchemaBuilding` (de `SqlDialect`), `LinkScoring` (de `RecordLinker`) y `Cli/OptionReaders`. Un trait no lleva constantes (piden PHP 8.2 y el piso es 8.1): se quedan en la clase. Ayudantes pequeños: `Database/RowValues` (lee las filas de PDO con tipo), `Parser/LineSpaces` (espacios de Unicode y marca BOM de cada línea; los puertos hacen lo mismo), `Parser/RegexAlternation`, `Parser/PhoneFormats` y `Database/Tables/TimestampColumns`.
- Orquesta: `Manager/PhoneDirectoryManagerV2` (`processFile`, por lotes de 5000). Enlaza registros: `RecordLinker`.
- Catálogo: `PhoneDirectoryCatalog` lee la tabla de directorios históricos de `data/directorios.php` (dato, no código).
- Privacidad: `Privacy` (vista de visitante por omisión; `Privacy::forOwner()` ve todo).
- CLI: `bin/phonedir` solo despacha; los comandos están en `Cli/` (`Application`, `Options`, `Databases`, `Formatter`, `Help`, `EntityId` y un
`*Command` por comando). Los errores del usuario se lanzan como `CliError`.

## Decisiones que no se cambian sin preguntar
- Un visitante solo ve guías con más de 92 años (en 2026, hasta 1933): se supone un suscriptor adulto de 18 años y
que vive hasta los 110. El propietario puede marcar una defunción con comprobante (`markDeceased`); aun así, esa
entrada no se muestra si murió hace menos de 50 años (`Privacy::YEARS_SINCE_DEATH`) ni mientras otra que pueda estar
viva comparta teléfono o dirección, sin distinguir mayúsculas, tildes ni abreviaturas de calle (`street_key`, `phone_key`). Si cambias cómo se calculan, hay que rehacer las guardadas.
- Una empresa sin nombre o sin calle no se guarda; si una base vieja ya tiene una, se sigue leyendo.
- Una empresa con un nombre de pila en su nombre se oculta como una persona; el propietario puede marcarla
publicable, con comprobante (`markPublishable`).
- Las listas de palabras salen de `data/palabras.json` (`bin/generar-palabras.php`) y se escriben en `StreetRules`, `LanguageDetector`,
`BusinessTypeDetector` y los puertos de Python y Java, entre las líneas `BEGIN generated` y `END generated`: no se editan a mano.
- `tests/fixtures/parser-evaluation.json` (casos inventados, con `falla_conocida`) mide el parser;
`tests/fixtures/parser-paridad.json` (`bin/generar-corpus-paridad.php`) exige que Python y Java den lo mismo que PHP.
- El código sin uso se marca `@deprecated` y no se borra (la lista de candidatos está en `02-PENDIENTES.md`; la persona decidió conservarlos). Los PR se abren en borrador y quien los abre los fusiona cuando la CI está en verde (regla de `CLAUDE.md`).
- MySQL: `SqlDialect::mysqlFoundRowsAttribute()` usa `Pdo\Mysql::ATTR_FOUND_ROWS` (PHP 8.4 o más) y cae a `PDO::MYSQL_ATTR_FOUND_ROWS` (8.1 a 8.3), para no tocar la constante que PHP 8.5 declara obsoleta.

## Comandos (desde `phone-directory/`)
```bash
composer install && ./vendor/bin/phpunit          # pruebas de PHP
php -d memory_limit=1G phpstan.phar analyse       # PHPStan (la 2.1.x más reciente)
php bin/evaluate-parser.php                       # conjunto de evaluación
php bin/generar-palabras.php --comprobar          # listas de palabras al día
php bin/generar-corpus-paridad.php --comprobar    # corpus de paridad al día
python3 -m unittest discover -s ports/python      # puerto de Python
javac -encoding UTF-8 -d /tmp/pd ports/java/*.java && (cd ports/java && java -cp /tmp/pd PhoneDirectoryParserTest)
php bin/phonedir help                             # CLI: import, search, stats, link, deceased, publishable, catalog
```
Conexión del CLI: `--dsn`, `--user`, `--password` o las variables `PHONEDIR_DSN`, `PHONEDIR_USER`, `PHONEDIR_PASSWORD`.

## Para desplegar
`despliegue/desplegar-vps.sh` (simula sin argumentos; `--aplicar` ejecuta; respalda antes de copiar; nunca usa
`rsync --delete`) copia las dos carpetas. Pasos para la persona: `00-LEEME.md`. Pendientes: `02-PENDIENTES.md`.
