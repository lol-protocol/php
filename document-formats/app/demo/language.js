// The words of the demo page in its language: translated texts, plurals, numbers, countries, and the
// marks a screen reader needs when a text falls back to English. Loaded after document-formats.js.

const i18n = new LocalizationManager();
const tr = (key, values) => formatMessage(i18n.t(key), values);
// A text that says how many: the plural form of the language ("1 format found"), and the number
// written the way the page writes numbers. num() is defined below; it is only called later.
const trCount = (key, count, values = {}) =>
    formatMessage(i18n.translateCount(key, count), {...values, count: num(count)});
// Text that tr() had to take from English because the language lacks it: it must be
// marked, or a screen reader would read it with the voice of the page's language.
const isFallback = (key) =>
    i18n.getLanguage() !== 'en' && LocalizationManager.lookup(i18n.translations, key) === null;
const fallbackLang = (key) => (isFallback(key) ? ' lang="en"' : '');
// The same mark on an element that JavaScript fills: English when it is, the page's language when not.
const markLang = (element, english) => {
    if (english) element.lang = 'en';
    else element.removeAttribute('lang');
};
// The CSV files hold their category, country, color and use texts in English.
const dataLang = () => (i18n.getLanguage() === 'en' ? '' : ' lang="en"');

const announce = (text, key) => {
    const status = document.getElementById('status');
    status.textContent = text;
    markLang(status, key && isFallback(key));
};

// Numbers and country names in the language of the page. translateDocument() replaces both formatters
// when the language changes. Digits stay Latin everywhere (Arabic too), as in the data, the search
// box and the downloaded CSV, and there is no thousands separator, so 1189 mm reads as one number.
let numberFormat = new Intl.NumberFormat('en', {maximumFractionDigits: 2, useGrouping: false});
let regionNames = null;
const setLocaleFormatters = (lang) => {
    try {
        numberFormat = new Intl.NumberFormat(lang, {maximumFractionDigits: 2, useGrouping: false, numberingSystem: 'latn'});
    } catch (error) { /* keep the previous one */ }
    try {
        regionNames = new Intl.DisplayNames([lang], {type: 'region'});
    } catch (error) {
        regionNames = null;
    }
};
// 8.27 -> "8,27" in German; a value that isn't a number is shown as it is.
const num = (value) => (value === '' || value === null || value === undefined || Number.isNaN(Number(value))
    ? String(value ?? '') : numberFormat.format(Number(value)));
const mm = () => i18n.t('format.millimeters', 'mm');
const sizeText = (format) => `${num(format.width_mm)}×${num(format.height_mm)}`;

// A country of the data in the language of the page, from its ISO code (Intl.DisplayNames).
// International and Europe have no code; they are regions, translated like the region filter.
const countryCodes = new Map();
const countryLabel = (country) => {
    const code = countryCodes.get(country);
    return (code && regionNames?.of(code)) || vocabularyLabel('regions', country);
};
const countryLang = (country) => (countryCodes.get(country) && regionNames ? '' : vocabularyLang('regions', country));

// "Large Format" -> "largeFormat", "Asia-Pacific" -> "asiaPacific": where a region or a category
// of the data sits in the translation files (regions.*, categories.*).
const vocabularyKey = (value) => String(value).split(/[\s/-]+/).filter(Boolean)
    .map((word, i) => (i ? word[0].toUpperCase() + word.slice(1).toLowerCase() : word.toLowerCase())).join('');
// A region or category in the language of the page; one the files don't have stays as the CSV writes it.
const vocabularyLabel = (group, value) => i18n.t(`${group}.${vocabularyKey(value)}`, value);
// Words the page translates carry no lang of their own; the others are the CSV's English.
const vocabularyLang = (group, value) =>
    LocalizationManager.lookup(i18n.translations, `${group}.${vocabularyKey(value)}`) === null ? dataLang() : '';
