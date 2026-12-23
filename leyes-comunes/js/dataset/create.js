// createDataset: what privacy-laws and copyright-laws had identical but needed something of each module.
// Each dataset.js calls it once with its own columns and checks and re-exports the result.
import { mkdirSync, writeFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { makeChanges } from "./changes.js";
import { makeLoadAndValidate } from "./load-and-validate.js";
import { makeLoaders } from "./load-files.js";
import { makeSources } from "./load-sources.js";
import { makeTranslations } from "./translations.js";

/**
 * Lo que en privacy-laws y copyright-laws era idéntico pero necesitaba algo de cada módulo: leer el CSV maestro y
 * sus archivos laterales, validar traducciones y cambios, validar todo junto, comparar dos versiones del CSV y
 * escribir los artefactos. Cada dataset.js lo llama una vez con lo suyo y re-exporta el resultado.
 *
 * @param {object} cfg
 * @param {string} cfg.masterCsv        ruta del CSV maestro
 * @param {string} cfg.builtDir          carpeta de salida de los artefactos
 * @param {string[]} cfg.columns        columnas del CSV maestro
 * @param {string[]} cfg.metaFields     columnas de control (no cuentan como cambio de una ley)
 * @param {string[]} cfg.translatedFields  columnas con texto traducible
 * @param {Function} cfg.parseMaster    texto CSV -> { records, header } (usa csv-parse, que vive en cada módulo)
 * @param {Function} cfg.validateRecords  reglas de cada fila (distintas en cada módulo)
 * @param {Function} cfg.validateSources  reglas de field_sources.csv (createValidateSources con lo de cada módulo)
 */
export function createDataset({ masterCsv, builtDir: defaultBuiltDir, columns, metaFields, translatedFields, parseMaster, validateRecords, validateSources }) {
  const loaders = makeLoaders({ masterCsv, parseMaster });
  const sources = makeSources({ masterCsv, parseMaster });
  const translations = makeTranslations({ translatedFields });
  const changes = makeChanges({ columns, metaFields });
  const parts = { ...loaders, ...sources, ...translations, ...changes };
  const loadAndValidate = makeLoadAndValidate({ masterCsv, parts, validateRecords, validateSources });

  function applyWrites(plan, builtDir = defaultBuiltDir) {
    for (const item of plan) {
      if (item.status === "same") continue;
      const path = join(builtDir, item.rel);
      mkdirSync(dirname(path), { recursive: true });
      writeFileSync(path, item.content);
    }
  }

  return { ...parts, loadAndValidate, applyWrites };
}
