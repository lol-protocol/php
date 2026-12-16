// Paper type names and message templates for the interface.

// Name of a paper type in a UI language. paper_types.csv carries Spanish
// (type_name) and English (type_name_en); the other 28 languages come from the
// row of paper_type_translations.csv for the same type_name. Anything missing
// or empty falls back to English, so a name is never blank.
const paperTypeName = (paperType, translations, lang) => {
    if (lang === 'es') return paperType.type_name;
    const translated = lang === 'en' ? null : translations?.[lang];
    return translated || paperType.type_name_en;
};

// Fills {name} placeholders: formatMessage('{count} found', {count: 3}) -> '3 found'.
// A placeholder with no value is left as it is, so a typo shows up on screen.
const formatMessage = (template, values = {}) =>
    String(template).replace(/\{(\w+)\}/g, (match, key) => (key in values ? values[key] : match));
