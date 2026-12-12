// Everything read and checked together: master, sources, changes and translations.
import { CHANGES_FILE, CHANGE_COLUMNS, TRANSLATIONS_FILE, TRANSLATION_COLUMNS } from "./names.js";
import { newerSourceWarnings, staleSourceWarnings } from "./warnings.js";

export function makeLoadAndValidate({ masterCsv, parts, validateRecords, validateSources }) {
  const { loadMaster, loadSide, loadSources, validateTranslations, validateChanges } = parts;

  function loadAndValidate(path = masterCsv, options = {}) {
    const { records, header } = loadMaster(path);
    const { errors, warnings } = validateRecords(records, header, options);
    const sources = loadSources(path);
    const changes = loadSide(path, CHANGES_FILE, CHANGE_COLUMNS);
    const translations = loadSide(path, TRANSLATIONS_FILE, TRANSLATION_COLUMNS);
    if (!errors.length) {
      const t = validateTranslations(translations.rows, records, translations.header);
      errors.push(...t.errors);
      warnings.push(...t.warnings);
      errors.push(...sources.problems, ...validateSources(sources.rows, records, sources.header), ...validateChanges(changes.rows, changes.header));
      if (!errors.length) warnings.push(...staleSourceWarnings(sources.rows, records, changes.rows), ...newerSourceWarnings(sources.rows, records));
    }
    return { records, errors, warnings, sources: sources.rows, changes: changes.rows, translations: translations.rows };
  }

  return loadAndValidate;
}
