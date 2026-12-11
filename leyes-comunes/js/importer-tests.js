// Pruebas del importador a MySQL / MariaDB que no necesitan servidor. Las comparten privacy-laws/ y
// copyright-laws/: cada una tiene `tests/importer.test.js`, un envoltorio que llama a
// `defineImporterTests({ root, loadMaster, masterCsv, columns })` con lo suyo.
//
// El importador de verdad (llenar la base y compararla con el CSV) lo corre el job `database` de
// laws-modules.yml con tests/database_check.php; esto vigila lo que se puede ver sin base:
//   - las columnas que inserta son las del CSV y existen en el esquema,
//   - ningún valor del CSV excede su VARCHAR (el modo estricto lo rechazaría: «Data too long»),
//   - los archivos laterales (fuentes por campo, historial, traducciones) tienen su tabla y se importan,
//   - borrar la base exige --yes y se niega antes de conectarse,
import { defineCliTests } from "./importer-tests/cli-tests.js";
import { defineCoreTests } from "./importer-tests/core-tests.js";
import { readContext } from "./importer-tests/context.js";
import { defineSchemaTests } from "./importer-tests/schema-tests.js";

export function defineImporterTests({ root, loadMaster, masterCsv, columns }) {
  const context = readContext({ root, columns });
  defineSchemaTests(context, { loadMaster, masterCsv });
  defineCoreTests(context);
  defineCliTests(context);
}
