// Reading a translation file: fetching it, finding a key in it, picking a plural form, parsing data-translate.

// Fetches one translation file, giving up after `timeout` ms.
const fetchTranslationFile = async (url, timeout) => {
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), timeout);
    try {
        const response = await fetchOk(url, {signal: controller.signal});
        return await response.json();
    } finally {
        clearTimeout(timeoutId);
    }
};

// The text at a dotted key ('header.title') of a translation tree; null when it is missing or empty.
const lookupTranslation = (tree, key) => {
    let value = tree;
    for (const part of key.split('.')) {
        if (typeof value === 'object' && value !== null && part in value) {
            value = value[part];
        } else {
            return null;
        }
    }
    return typeof value === 'string' && value !== '' ? value : null;
};

// A text that says a number: "1 format found", "2 formats found". The plural forms of a key live
// next to it as key_zero, key_one, key_two, key_few, key_many (the categories of
// Intl.PluralRules); key itself is the "other" form, and the only one a language must have.
// A language uses its own forms; only when it lacks the key altogether does English answer.
const PLURAL_SUFFIX = /_(zero|one|two|few|many)$/;

const pickPlural = (tree, lang, key, count) => {
    let category = 'other';
    try { category = new Intl.PluralRules(lang).select(count); } catch (error) { /* unknown locale */ }
    return (category !== 'other' && lookupTranslation(tree, `${key}_${category}`)) || lookupTranslation(tree, key);
};

// "header.title|search.placeholder:placeholder" -> [{key: 'header.title', attr: null},
// {key: 'search.placeholder', attr: 'placeholder'}]. No attr means the element's text.
const parseTranslateAttr = (value) => String(value ?? '').split('|').filter(part => part.trim()).map(part => {
    const [key, attr] = part.split(':');
    return {key: key.trim(), attr: attr?.trim() || null};
});
