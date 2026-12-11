// LocalizationManager: the interface language, its strings, plural forms, numbers and units.

class LocalizationManager {
    static LANGUAGE_NAMES = {
        'en': 'English', 'es': 'Español', 'fr': 'Français', 'de': 'Deutsch',
        'zh': '中文', 'ja': '日本語', 'pt': 'Português', 'ru': 'Русский',
        'ar': 'العربية', 'ko': '한국어', 'it': 'Italiano', 'nl': 'Nederlands',
        'tr': 'Türkçe', 'hi': 'हिन्दी', 'th': 'ไทย', 'vi': 'Tiếng Việt',
        'pl': 'Polski', 'sv': 'Svenska', 'no': 'Norsk', 'da': 'Dansk',
        'fi': 'Suomi', 'el': 'Ελληνικά', 'cs': 'Čeština', 'hu': 'Magyar',
        'ro': 'Română', 'bg': 'Български', 'sr': 'Српски', 'hr': 'Hrvatski',
        'sk': 'Slovenčina', 'uk': 'Українська'
    };

    // Languages written right to left. Only Arabic has a translation file today; the others
    // are listed so that adding one needs no change here.
    static RTL_LANGUAGES = new Set(['ar', 'he', 'fa', 'ur']);

    static isRtl(langCode) {
        return LocalizationManager.RTL_LANGUAGES.has(langCode);
    }

    // The language the person chose last time. Reading or writing it can throw when the browser
    // blocks storage (some private modes, sandboxed frames, cookies blocked): then the page still
    // works and switches languages; it only doesn't remember the choice.
    static savedLanguage() {
        try {
            return localStorage.getItem('preferredLanguage');
        } catch (error) {
            return null;
        }
    }

    static saveLanguage(langCode) {
        try {
            localStorage.setItem('preferredLanguage', langCode);
        } catch (error) { /* not remembered, see savedLanguage() */ }
    }

    constructor(translationsPath = 'translations') {
        this.translationsPath = translationsPath;
        this.currentLanguage = LocalizationManager.savedLanguage() || 'en';
        this.translations = {};
        // English text, used for any string the current language leaves empty or lacks.
        this.english = null;
        this.supportedLanguagesSet = new Set(Object.keys(LocalizationManager.LANGUAGE_NAMES));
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
            LocalizationManager.saveLanguage(langCode);
            this.notifyListeners();
        } catch (error) {
            if (request !== this.lastRequest) return;
            console.error(`Error loading language ${langCode}:`, error);
            if (langCode !== 'en') {
                await this.loadLanguage('en', timeout);
            }
        }
    }

    async _fetchTranslations(langCode, timeout) {
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), timeout);
        try {
            const response = await fetchOk(`${this.translationsPath}/${langCode}.json`, {signal: controller.signal});
            return await response.json();
        } finally {
            clearTimeout(timeoutId);
        }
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
        let value = tree;
        for (const k of key.split('.')) {
            if (typeof value === 'object' && value !== null && k in value) {
                value = value[k];
            } else {
                return null;
            }
        }
        return typeof value === 'string' && value !== '' ? value : null;
    }

    // Order: the current language, then English, then defaultValue. An empty string
    // counts as missing, so a partly translated file never leaves a blank label.
    translate(key, defaultValue = key) {
        return LocalizationManager.lookup(this.translations, key)
            ?? LocalizationManager.lookup(this.english, key)
            ?? defaultValue;
    }

    t(key, defaultValue = key) {
        return this.translate(key, defaultValue);
    }

    // A text that says a number: "1 format found", "2 formats found". The plural forms of a key live
    // next to it as key_zero, key_one, key_two, key_few, key_many (the categories of
    // Intl.PluralRules); key itself is the "other" form, and the only one a language must have.
    // A language uses its own forms; only when it lacks the key altogether does English answer.
    static PLURAL_SUFFIX = /_(zero|one|two|few|many)$/;

    translateCount(key, count) {
        const pick = (tree, lang) => {
            let category = 'other';
            try { category = new Intl.PluralRules(lang).select(count); } catch (error) { /* unknown locale */ }
            return (category !== 'other' && LocalizationManager.lookup(tree, `${key}_${category}`)) ||
                LocalizationManager.lookup(tree, key);
        };
        return pick(this.translations, this.currentLanguage) ?? pick(this.english, 'en') ?? key;
    }

    // "header.title|search.placeholder:placeholder" -> [{key: 'header.title', attr: null},
    // {key: 'search.placeholder', attr: 'placeholder'}]. No attr means the element's text.
    static parseTranslateAttr(value) {
        return String(value ?? '').split('|').filter(part => part.trim()).map(part => {
            const [key, attr] = part.split(':');
            return {key: key.trim(), attr: attr?.trim() || null};
        });
    }

    // Sets the text or attribute of one element for each key it names.
    _apply(element, value) {
        for (const {key, attr} of LocalizationManager.parseTranslateAttr(value)) {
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
        return LocalizationManager.LANGUAGE_NAMES[langCode] || langCode;
    }
}

// Usage:
// const i18n = new LocalizationManager('translations');
// await i18n.init();
// const text = i18n.t('header.title');
// i18n.subscribe(lang => console.log(`Language changed to ${lang}`));
