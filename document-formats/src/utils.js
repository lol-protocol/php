// Small helpers every other module uses: memoization, grouping, units, text normalisation and HTML escaping.

// Memoization decorator for expensive calculations. The caches built with it have no limit,
// and that is fine at this size: asking for the similarity of every pair of the ~200 format
// names (the worst case, 20,000 pairs) holds about 2 MB; a normal session holds a few KB.
const memoize = (fn, keyFn = (...args) => JSON.stringify(args)) => {
    const cache = new Map();
    return (...args) => {
        const key = keyFn(...args);
        if (cache.has(key)) return cache.get(key);
        const result = fn(...args);
        cache.set(key, result);
        return result;
    };
};

// Generic groupBy utility - single iteration for all groupings
const groupBy = (items, keyFn) => {
    const groups = new Map();
    items.forEach(item => {
        const key = keyFn(item);
        if (!groups.has(key)) groups.set(key, []);
        groups.get(key).push(item);
    });
    return groups;
};

// One place for the inch/millimetre factor and for the rounding every report uses.
const MM_PER_INCH = 25.4;
const mmToInches = (mm) => mm / MM_PER_INCH;
const inchesToMm = (inches) => inches * MM_PER_INCH;
// Fixed decimals as text ("21.0"), so reports keep their trailing zeros.
const fixed = (value, decimals = 1) => Number(value).toFixed(decimals);

// A sheet's two sizes as the reports write them, from a row of the catalogs.
const sizeInBoth = (format) => ({
    mm: `${format.width_mm}×${format.height_mm}`,
    inches: `${format.width_inches}"×${format.height_inches}"`
});

// Text as it is compared when searching: lower case, and Latin letters without their accents
// ("Papel térmico" and "papel termico" are the same). Only the combining marks of Latin letters
// are removed, so Devanagari, Thai or Arabic text keeps the marks that give it its meaning.
const normalizeText = (value) =>
    String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').normalize('NFC').toLowerCase();

// The words of a text as the search compares them: normalised, split on spaces, and without the
// punctuation around each one, so "(Letter)" and "Letter," are both "letter" while "8.5x11" and
// "U.S" keep their inner marks. Marks and digits count as part of a word (Thai, Devanagari).
const searchWords = (text) => normalizeText(text).split(/\s+/)
    .map(word => word.replace(/^[^\p{L}\p{M}\p{N}]+|[^\p{L}\p{M}\p{N}]+$/gu, ''))
    .filter(Boolean);

const HTML_ESCAPES = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'};
const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, char => HTML_ESCAPES[char]);
