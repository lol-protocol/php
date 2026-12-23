// The translated values (value_translations.csv): which ones are live, whether the rows are valid, the dictionaries.
import { TRANSLATIONS_FILE, TRANSLATION_COLUMNS, TRANSLATION_LANGS } from "./names.js";
import { isNotSpecified } from "./checks.js";

export function makeTranslations({ translatedFields }) {
  /** The English values that can be translated: every non-empty descriptive value of every law. */
  function translatableValues(records) {
    const values = new Set();
    for (const record of records) {
      for (const field of translatedFields) {
        const value = (record[field] ?? "").trim();
        if (value && !isNotSpecified(value)) values.add(value);
      }
    }
    return values;
  }

  function validateTranslations(rows, records, header = TRANSLATION_COLUMNS) {
    const errors = [];
    const warnings = [];
    if (header.join(",") !== TRANSLATION_COLUMNS.join(",")) return { errors: [`${TRANSLATIONS_FILE}: header must be exactly: ${TRANSLATION_COLUMNS.join(",")}`], warnings };
    const live = translatableValues(records);
    const seen = new Set();
    let orphans = 0;
    rows.forEach((row, index) => {
      const fail = (message) => errors.push(`${TRANSLATIONS_FILE} line ${index + 2}: ${message}`);
      if (!TRANSLATION_LANGS.includes(row.lang)) fail(`lang must be one of ${TRANSLATION_LANGS.join("|")}, got ${JSON.stringify(row.lang)}`);
      if (!row.source || !row.text) fail("source and text are required");
      if (row.text !== row.text.trim()) fail("text has leading/trailing whitespace");
      const key = `${row.lang}|${row.source}`;
      if (seen.has(key)) fail(`second translation of ${JSON.stringify(row.source.slice(0, 60))} into ${row.lang}`);
      seen.add(key);
      if (!live.has(row.source)) orphans++;
    });
    if (orphans) warnings.push(`${TRANSLATIONS_FILE}: ${orphans} translation(s) no longer match any value (they are not published); remove them or translate the new text`);
    return { errors, warnings };
  }

  /** { lang: { english text: translation } } for the values that still exist. */
  function translationDictionaries(rows, records) {
    const live = translatableValues(records);
    const dictionaries = {};
    for (const row of rows) {
      if (!live.has(row.source)) continue;
      (dictionaries[row.lang] ??= {})[row.source] = row.text;
    }
    for (const lang of Object.keys(dictionaries)) {
      dictionaries[lang] = Object.fromEntries(Object.entries(dictionaries[lang]).sort(([a], [b]) => (a < b ? -1 : a > b ? 1 : 0)));
    }
    return dictionaries;
  }

  return { translatableValues, validateTranslations, translationDictionaries };
}
