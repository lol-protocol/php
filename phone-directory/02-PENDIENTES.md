# 📋 Pendientes de phone-directory

Solo lo que quedó anotado en la conversación o salió de este pulido. Nada inventado.

## 🔴 Prioridad alta (los hace una persona, no el código)
- Proteger la rama `master` en GitHub (ajuste del repositorio).
- Activar el reporte privado de vulnerabilidades en GitHub (ajuste del repositorio).

## 🟠 Prioridad media
- Probar el parser con fragmentos **reales** (aunque estén anonimizados) de guías escaneadas: los 95 casos de
`tests/fixtures/parser-evaluation.json` están inventados y no miden los fallos reales.
- Verificar Ubuntu 26.04 y PHP 8.5: hoy solo se probó Ubuntu 24.04 con PHP 8.3 (la CI llega a PHP 8.4).
- Completar los datos del VPS (`<<COMPLETAR_VPS_HOST>>`, `<<COMPLETAR_VPS_USUARIO>>`, `<<COMPLETAR_VPS_RUTA>>`)
y decidir qué base se usa allá (SQLite, MySQL o PostgreSQL).
- Regenerar `../manifiesto.tsv` tras fusionar esto: `python3 .github/scripts/manifiesto-repositorio.py`
(desde la raíz del repositorio; no está en la CI de los PR, así que se queda viejo con cada cambio).
- Borrar la rama sobrante `claude/revision-errores-manifiesto` (sin PR; no se puede borrar desde la sesión de la nube: hay que hacerlo a mano en GitHub).

- Quitar los alias `PhoneDirectory\PhoneDirectoryPDODatabase` y `PhoneDirectory\JuridicalEntityPDODatabase` (`@deprecated` desde 2026-12; las clases están en `PhoneDirectory\Database\`) cuando nadie los use: hoy se conservan para no romper a quien los llame.
- Los puertos de Python y Java ya están partidos por clase; siguen sobre 100 líneas `ports/java/MultiLanguagePhoneDirectoryParser.java` (263) y `StreetRules.java` (189), que agrupan una clase cada uno. Las tres versiones deben seguir iguales (`bin/generar-corpus-paridad.php --comprobar`).
- `Manager/PhoneDirectoryManagerV2` (362 líneas) se deja como está a propósito: son unos 30 métodos de una o dos líneas que delegan.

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

- Los tests siguen por encima de 100 líneas (p. ej. `PhoneDirectoryDatabaseTest`, `PhoneDirectoryParserTest`, `CliTest`): `FileSizeLimitTest` solo vigila `src/`, `bin/` y `examples/`. Partirlos por tema y sacar ayudas comunes queda para otra ronda.
