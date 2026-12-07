// Machine translations of the descriptive values: keyed by the exact English text, published per language. (the test lives in leyes-comunes/tests/).
import { DATA_DIR, TRANSLATED_FIELDS, TRANSLATION_LANGS, buildArtifacts, loadAndValidate, translatableValues, translationDictionaries, translationFile, validateTranslations } from "../scripts/lib/dataset.js";
import { coverage, missing, importedRows, pruned } from "../scripts/translations.js";
import { defineTranslations } from "../../leyes-comunes/tests/translations.js";

defineTranslations({ DATA_DIR, TRANSLATED_FIELDS, TRANSLATION_LANGS, buildArtifacts, loadAndValidate, translatableValues, translationDictionaries, translationFile, validateTranslations, coverage, missing, importedRows, pruned });
