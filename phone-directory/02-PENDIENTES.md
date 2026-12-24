# 📋 Pendientes de phone-directory

Solo lo que quedó anotado en la conversación o salió de este pulido. Nada inventado.

## 🔴 Prioridad alta (los hace una persona, no el código)
- Proteger la rama `master` en GitHub (ajuste del repositorio).
- Activar el reporte privado de vulnerabilidades en GitHub (ajuste del repositorio).

## 🟠 Prioridad media
- Probar el parser con fragmentos **reales** (aunque estén anonimizados) de guías escaneadas: los 95 casos de
`tests/fixtures/parser-evaluation.json` están inventados y no miden los fallos reales.
- Verificar Ubuntu 26.04 y PHP 8.5: hoy solo se probó Ubuntu 24.04 con PHP 8.3 (la CI llega a PHP 8.4). Ya se evitó la constante de MySQL que PHP 8.5 declara obsoleta (`SqlDialect::mysqlFoundRowsAttribute()`), pero nadie ha corrido la suite en 8.5: hay que hacerlo en un Ubuntu 26.04 (`composer install && ./vendor/bin/phpunit`).
- Completar los datos del VPS (`<<COMPLETAR_VPS_HOST>>`, `<<COMPLETAR_VPS_USUARIO>>`, `<<COMPLETAR_VPS_RUTA>>`)
y decidir qué base se usa allá (SQLite, MySQL o PostgreSQL).
- Regenerar `manifiesto.tsv` de esta carpeta (`python3 .github/scripts/manifiesto.py phone-directory`, desde la raíz) con cada cambio de archivos, y el de la raíz (`python3 .github/scripts/manifiesto-repositorio.py`) tras fusionar; el de la raíz no está en la CI de los PR, así que se queda viejo.
- Borrar la rama sobrante `claude/revision-errores-manifiesto` (sin PR; no se puede borrar desde la sesión de la nube: hay que hacerlo a mano en GitHub).

- Quitar los alias `PhoneDirectory\PhoneDirectoryPDODatabase` y `PhoneDirectory\JuridicalEntityPDODatabase` (`@deprecated` desde 2026-12; las clases están en `PhoneDirectory\Database\`) cuando nadie los use: hoy se conservan para no romper a quien los llame.
- Los puertos de Python y Java ya están partidos por clase; siguen sobre 100 líneas `ports/java/MultiLanguagePhoneDirectoryParser.java` (267), `SingleLineEntrySplitter.java` (189), `EvaluationSetCheck.java` (187) y `StreetRules.java` (161), que agrupan una clase cada uno. Las tres versiones deben seguir iguales (`bin/generar-corpus-paridad.php --comprobar`).
- En PHP siguen sobre 100 líneas `Parser/StreetRules` (157; sus palabras las genera `bin/generar-palabras.php`, así que partirla pide tocar `WordListSync`), `Privacy` (135, casi la mitad es documentación), `Parser/PhonePattern` (131), `Entity/PhoneDirectoryEntry` (128), `Parser/ParserEvaluation` (125), `Parser/MultiLanguageStreaming` (125), `Entity/JuridicalEntity` (124) y unos pocos más.
- `Manager/PhoneDirectoryManagerV2` (120 líneas) delega en `NaturalPeopleOperations`, `JuridicalEntitiesOperations` y `FileImport` (traits de entre 75 y 93 líneas con métodos de una o dos líneas que delegan): se deja así a propósito.

## 🧹 Candidatos a prescindibles (solo informe: nada se borra sin decisión de la persona)
Un módulo expone API que nadie llama dentro de él, así que «sin uso» no basta para quitar algo. Cada renglón dice qué es,
cuántas líneas ocupa, qué lo sostiene y qué se pierde si se quita. Cifras tomadas de `master` el 2026-12-23.

**Decisión de la persona (2026-12-23):** se conservan los 5 métodos sin llamadas, los alias `@deprecated` y `ParserConfig`; no se borra nada de esta lista.

**Código con 0 llamadas (ni `src/`, ni `tests/`, ni `examples/`, ni `bin/`, ni los puertos):**
- `Config/ParserConfig.php` · 49 líneas · ya `@deprecated` (2026-11). Los límites que describe viven como constantes donde se aplican. Lo cita `docs/PROJECT_COMPLETION_REPORT.md`.
- `Entity/EntryAddressDelegates::getGeoLocation()` · 5 líneas · el resto del trait delega en `GeoLocation`, esto lo expone entero. API pública.
- `Manager/JuridicalEntitiesOperations::getJuridicalEntity()`, `updateJuridicalEntity()` y `deleteJuridicalEntity()` · 15 líneas · simétricas a las de personas, que sí se usan; sin ellas el gestor no podría leer, editar ni borrar una empresa.
- `Manager/PhoneDirectoryManagerV2::getParser()` · 5 líneas · da acceso al parser interno.
- `SqlDialect::getDriver()` · 5 líneas · solo informativo.

**Ya marcado `@deprecated` (conservado por la regla del repositorio):**
- `Database/RowQueries::findMany()` y `getAllOrdered()` · 15 líneas, más `DatabaseConstants::QUERY_GET_ALL` (1) · devuelven todas las filas sin filtro de privacidad: riesgo si alguien los usa.
- `Parser/PhoneDirectoryParser::extractStreet()` · 12 líneas con su docblock y un `@phpstan-ignore` · lo sustituyó `LineFacts`.
- `src/PhoneDirectory/PhoneDirectoryPDODatabase.php` y `JuridicalEntityPDODatabase.php` · 13 + 13 líneas · alias de las clases que pasaron a `Database/`; solo los usa `tests/PhoneDirectory/MovedDatabaseNamesTest.php` (29 líneas), que existe para vigilarlos. Se pierde la compatibilidad con quien aún los llame.
- `DatabaseConstants::SQL_BACKFILL_NOT_NULL_ERROR` · 2 líneas · alias del nombre viejo de una constante.

**No es código muerto, pero se solapa:**
- `docs/PROJECT_COMPLETION_REPORT.md` (66 líneas): su sección «Pendientes» repite la de este archivo y su «Qué incluye» repite el `README.md` (615 líneas).
- `00-LEEME.md` (43 líneas): pasos de Windows a VPS; lo demás está en `README.md` y `00-CONTEXTO_IA.md`.
- `docs/ESTIMATES_AND_SCALABILITY.md` (104 líneas): sus cifras se rehicieron el 2026-12-23 con `bin/benchmark.php` (PHP 8.3, 4 núcleos); la CI no las rehace, así que envejecen con el código.
- Puerto de Python: `database.py` (109) + `manager.py` (54) + `__main__.py` (43) = 206 líneas. Solo guardan personas en SQLite y no tienen claves fonéticas; los usa `ManagerTest`. Quitarlos deja el puerto como parser puro.

## 🟡 Prioridad baja (fallos conocidos del parser, raros)
- Portugués: `R. Augusta 100 - 2.º Esq.` (`R.` no cuenta como palabra de calle).
- Letras cirílicas dentro de un teléfono.
- Inglés: `RR 2` y `General Delivery` no son calles. Francés: la central con nombre `Passy 12-34`.
- Un punto y coma dentro de una dirección (`12 Oak St; Apt 3`) ahora parte el campo.
- Las tablas de archivos de los README de otras carpetas siguen ahí, aunque `../manifiesto.tsv` ya las aprovecha.

## ✅ Decidido (no tocar sin preguntar)
- Parientes de un fallecido: la entrada no se muestra al visitante mientras otra que pueda estar viva comparta
teléfono o dirección exacta.
- `manifiesto.tsv` de la raíz no va en la CI de los PR, a propósito.
- Código sin uso se marca `@deprecated` y se deja donde está (regla del repositorio).

