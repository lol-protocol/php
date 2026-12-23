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
const chooseLanguage = (fromUrl) => {
    const browserLanguage = (navigator.language || '').slice(0, 2).toLowerCase();
    if (fromUrl in LocalizationManager.LANGUAGE_NAMES) {
        i18n.currentLanguage = fromUrl;
    } else if (!LocalizationManager.savedLanguage() && browserLanguage in LocalizationManager.LANGUAGE_NAMES) {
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
