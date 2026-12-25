// The language picker, and the language the page starts in. Uses demo/language.js.

const setupLanguageSelect = (select) => {
    for (const [code, name] of Object.entries(LocalizationManager.LANGUAGE_NAMES)) {
        const option = document.createElement('option');
        option.value = code;
        option.lang = code;
        option.textContent = name;
        select.appendChild(option);
    }
    select.addEventListener('change', () => i18n.setLanguage(select.value));
};

// The language: the one in the URL, else the saved one, else (first visit) the browser's
// when the demo has it.
// Browsers name Norwegian by its written forms (nb, nn); the demo's file is "no".
const LANGUAGE_ALIASES = {nb: 'no', nn: 'no'};

const chooseLanguage = (fromUrl) => {
    const code = (navigator.language || '').slice(0, 2).toLowerCase();
    const browserLanguage = LANGUAGE_ALIASES[code] ?? code;
    // Object.hasOwn, not `in`: "#lang=constructor" is no language.
    const has = (lang) => Object.hasOwn(LocalizationManager.LANGUAGE_NAMES, lang ?? '');
    if (has(fromUrl)) {
        i18n.currentLanguage = fromUrl;
    } else if (!LocalizationManager.savedLanguage() && has(browserLanguage)) {
        i18n.currentLanguage = browserLanguage;
    }
};

// The words written in the HTML (data-translate), and the language and direction of the document.
const translateDocument = () => {
    const lang = i18n.getLanguage();
    document.documentElement.lang = lang;
    document.documentElement.dir = LocalizationManager.isRtl(lang) ? 'rtl' : 'ltr';
    setLocaleFormatters(lang);
    document.title = tr('demo.title');
    i18n.translateElement(document.body);
    // A string the language lacks shows in English: say so, or a screen reader
    // would read it with the voice of the page's language.
    document.querySelectorAll('[data-translate]').forEach(el => {
        markLang(el, isFallback(el.dataset.translate.split(':')[0]));
    });
};
