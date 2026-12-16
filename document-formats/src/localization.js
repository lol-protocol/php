// LocalizationManager: the interface language, its strings, plural forms, numbers and units.

class LocalizationManager {
    static LANGUAGE_NAMES = LANGUAGE_NAMES;
    static RTL_LANGUAGES = RTL_LANGUAGES;

    static isRtl(langCode) {
        return RTL_LANGUAGES.has(langCode);
    }

    static savedLanguage() {
        return readSavedLanguage();
    }

    static saveLanguage(langCode) {
        writeSavedLanguage(langCode);
    }

    constructor(translationsPath = 'translations') {
        this.translationsPath = translationsPath;
        this.currentLanguage = readSavedLanguage() || 'en';
        this.translations = {};
        // English text, used for any string the current language leaves empty or lacks.
        this.english = null;
        this.supportedLanguagesSet = new Set(Object.keys(LANGUAGE_NAMES));
        this.listeners = new Map();
        this.listenerIdCounter = 0;
    }

    async init() {
        await this.loadLanguage(this.currentLanguage);
    }

    async loadLanguage(langCode, timeout = 5000) {
        if (!this.supportedLanguagesSet.has(langCode)) {
            console.warn(`Language ${langCode} not supported, falling back to English`);
            langCode = 'en';
        }

        // Each call is numbered: when the person picks French and then German before French has
        // arrived, the French answer comes last but is stale, and must not win.
        const request = this.lastRequest = (this.lastRequest ?? 0) + 1;
        try {
            const translations = await this._fetchTranslations(langCode, timeout);
            if (langCode !== 'en') await this.loadEnglish(timeout);
            if (request !== this.lastRequest) return;
            this.translations = translations;
            if (langCode === 'en') this.english = translations;
            this.currentLanguage = langCode;
            writeSavedLanguage(langCode);
            this.notifyListeners();
        } catch (error) {
            if (request !== this.lastRequest) return;
            console.error(`Error loading language ${langCode}:`, error);
            if (langCode !== 'en') {
                await this.loadLanguage('en', timeout);
            }
        }
    }

    _fetchTranslations(langCode, timeout) {
        return fetchTranslationFile(`${this.translationsPath}/${langCode}.json`, timeout);
    }

    // The English file is only a fallback: if it can't be read, the page still works,
    // and a missing string shows the key (or the default passed to translate()).
    async loadEnglish(timeout) {
        if (this.english) return;
        try {
            this.english = await this._fetchTranslations('en', timeout);
        } catch (error) {
            console.warn('English fallback not available:', error);
        }
    }

    setLanguage(langCode) {
        return this.loadLanguage(langCode);
    }

    getLanguage() {
        return this.currentLanguage;
    }

    getSupportedLanguages() {
        return Array.from(this.supportedLanguagesSet);
    }

    static lookup(tree, key) {
        return lookupTranslation(tree, key);
    }

    // Order: the current language, then English, then defaultValue. An empty string
    // counts as missing, so a partly translated file never leaves a blank label.
    translate(key, defaultValue = key) {
        return lookupTranslation(this.translations, key)
            ?? lookupTranslation(this.english, key)
            ?? defaultValue;
    }

    t(key, defaultValue = key) {
        return this.translate(key, defaultValue);
    }

    static PLURAL_SUFFIX = PLURAL_SUFFIX;

    translateCount(key, count) {
        return pickPlural(this.translations, this.currentLanguage, key, count)
            ?? pickPlural(this.english, 'en', key, count) ?? key;
    }

    static parseTranslateAttr(value) {
        return parseTranslateAttr(value);
    }

    // Sets the text or attribute of one element for each key it names.
    _apply(element, value) {
        for (const {key, attr} of parseTranslateAttr(value)) {
            const translated = this.translate(key);
            if (attr) element.setAttribute(attr, translated);
            else element.textContent = translated;
        }
    }

    translateElement(element) {
        this._apply(element, element.getAttribute('data-translate'));

        // querySelectorAll already returns every descendant, so each is applied once, not recursed into.
        element.querySelectorAll('[data-translate]').forEach(el => this._apply(el, el.getAttribute('data-translate')));
    }

    translatePage() {
        if (typeof requestAnimationFrame === 'undefined') {
            this.translateElement(document.documentElement);
            return;
        }

        // One frame, so a page with many strings repaints once.
        requestAnimationFrame(() => {
            document.querySelectorAll('[data-translate]').forEach(el => this._apply(el, el.getAttribute('data-translate')));
        });
    }

    subscribe(callback) {
        const id = this.listenerIdCounter++;
        this.listeners.set(id, callback);
        return () => {
            this.listeners.delete(id);
        };
    }

    notifyListeners() {
        this.listeners.forEach(callback => callback(this.currentLanguage));
    }

    getLanguageName(langCode) {
        return LANGUAGE_NAMES[langCode] || langCode;
    }
}

// Usage:
// const i18n = new LocalizationManager('translations');
// await i18n.init();
// const text = i18n.t('header.title');
// i18n.subscribe(lang => console.log(`Language changed to ${lang}`));
