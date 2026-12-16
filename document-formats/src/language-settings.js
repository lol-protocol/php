// The languages of the interface, which of them are written right to left, and the one the person chose last time.

// Code -> name in its own language. A language is supported when it is here and has a file in app/translations/.
const LANGUAGE_NAMES = {
    'en': 'English', 'es': 'Español', 'fr': 'Français', 'de': 'Deutsch',
    'zh': '中文', 'ja': '日本語', 'pt': 'Português', 'ru': 'Русский',
    'ar': 'العربية', 'ko': '한국어', 'it': 'Italiano', 'nl': 'Nederlands',
    'tr': 'Türkçe', 'hi': 'हिन्दी', 'th': 'ไทย', 'vi': 'Tiếng Việt',
    'pl': 'Polski', 'sv': 'Svenska', 'no': 'Norsk', 'da': 'Dansk',
    'fi': 'Suomi', 'el': 'Ελληνικά', 'cs': 'Čeština', 'hu': 'Magyar',
    'ro': 'Română', 'bg': 'Български', 'sr': 'Српски', 'hr': 'Hrvatski',
    'sk': 'Slovenčina', 'uk': 'Українська'
};;

// Languages written right to left. Only Arabic has a translation file today; the others
// are listed so that adding one needs no change here.
const RTL_LANGUAGES = new Set(['ar', 'he', 'fa', 'ur']);

// The language the person chose last time. Reading or writing it can throw when the browser
// blocks storage (some private modes, sandboxed frames, cookies blocked): then the page still
// works and switches languages; it only doesn't remember the choice.
const readSavedLanguage = () => {
    try {
        return localStorage.getItem('preferredLanguage');
    } catch (error) {
        return null;
    }
};

const writeSavedLanguage = (langCode) => {
    try {
        localStorage.setItem('preferredLanguage', langCode);
    } catch (error) { /* not remembered, see readSavedLanguage() */ }
};
