# Localization System (i18n) - Complete Guide

The Document Formats Database includes a multi-language localization system with **30 languages**. The country catalog (`countries/countries_200_complete.csv`) covers 226 countries and territories.

## Supported Languages

The system supports the following 30 languages, and **all of them are complete**: each file has
all 184 strings. English and Spanish were written first, then German, French, Japanese and
Chinese, and last the other 24; none has been reviewed by a native speaker yet, so corrections
are welcome. A string a language leaves empty or lacks is shown in English.

- **English** (en) - English
- **Spanish** (es) - Español
- **French** (fr) - Français
- **German** (de) - Deutsch
- **Chinese** (zh) - 中文
- **Japanese** (ja) - 日本語
- **Portuguese** (pt) - Português
- **Russian** (ru) - Русский
- **Arabic** (ar) - العربية
- **Korean** (ko) - 한국어
- **Italian** (it) - Italiano
- **Dutch** (nl) - Nederlands
- **Turkish** (tr) - Türkçe
- **Hindi** (hi) - हिन्दी
- **Thai** (th) - ไทย
- **Vietnamese** (vi) - Tiếng Việt
- **Polish** (pl) - Polski
- **Swedish** (sv) - Svenska
- **Norwegian** (no) - Norsk
- **Danish** (da) - Dansk
- **Finnish** (fi) - Suomi
- **Greek** (el) - Ελληνικά
- **Czech** (cs) - Čeština
- **Hungarian** (hu) - Magyar
- **Romanian** (ro) - Română
- **Bulgarian** (bg) - Български
- **Serbian** (sr) - Српски
- **Croatian** (hr) - Hrvatski
- **Slovak** (sk) - Slovenčina
- **Ukrainian** (uk) - Українська

## Quick Start

### Basic Usage

```javascript
// Initialize the localization manager
const i18n = new LocalizationManager('translations');
await i18n.init();

// Get a translated string
const title = i18n.t('header.title');
console.log(title); // "Document Format Browser" (or translated version)

// Change language
await i18n.setLanguage('es');
const titleSpanish = i18n.t('header.title');
console.log(titleSpanish); // "Navegador de Formatos de Documentos"
```

### HTML Integration

Use `data-translate` attributes to mark elements for translation:

```html
<h1 data-translate="header.title"></h1>
<p data-translate="header.subtitle"></p>

<input type="text" data-translate="search.placeholder:placeholder">
```

Then call `translatePage()` after language change:

```javascript
await i18n.setLanguage('fr');
i18n.translatePage();
```

## LocalizationManager API

### Constructor

```javascript
const i18n = new LocalizationManager(translationsPath = 'translations');
```

- `translationsPath`: Path to the translations directory (default: 'translations')

### Methods

#### `init()`

Initialize the localization manager and load the preferred language (or English as fallback).

```javascript
await i18n.init();
```

#### `loadLanguage(langCode)`

Load a specific language.

```javascript
await i18n.loadLanguage('de');
```

#### `setLanguage(langCode)`

Change the current language and save preference to localStorage.

```javascript
await i18n.setLanguage('ja');
```

#### `getLanguage()`

Get the currently active language code.

```javascript
const current = i18n.getLanguage();
console.log(current); // 'en', 'es', 'fr', etc.
```

#### `getSupportedLanguages()`

Get list of all supported language codes.

```javascript
const langs = i18n.getSupportedLanguages();
// ['en', 'es', 'fr', 'de', 'zh', 'ja', ...]
```

#### `translate(key, defaultValue = key)`

Translate a key using dot notation. Looks the key up in the current language; if it is missing
or empty, uses the English text; if English doesn't have it either, returns the default value
(the key itself unless you pass one).

```javascript
const text = i18n.translate('header.title');
const fallback = i18n.translate('unknown.key', 'Default Text');
```

#### `t(key, defaultValue = key)`

Shorthand for `translate()`.

```javascript
const text = i18n.t('format.name');
```

#### `translateElement(element)`

Translate all `data-translate` attributes in an element and its children.

```javascript
i18n.translateElement(document.getElementById('app'));
```

#### `translatePage()`

Translate all `data-translate` attributes on the entire page.

```javascript
i18n.translatePage();
```

#### `subscribe(callback)`

Subscribe to language change events. Returns unsubscribe function.

```javascript
const unsubscribe = i18n.subscribe(lang => {
    console.log(`Language changed to ${lang}`);
});

// Unsubscribe later
unsubscribe();
```

#### `getLanguageName(langCode)`

Get the display name for a language code in that language.

```javascript
console.log(i18n.getLanguageName('es')); // 'Español'
console.log(i18n.getLanguageName('ja')); // '日本語'
console.log(i18n.getLanguageName('ar')); // 'العربية'
```

## Translation File Structure

Translation files are JSON files located in the `translations/` directory. Each file follows this structure:

```json
{
  "header": {
    "title": "Document Format Browser",
    "subtitle": "Global Database...",
    "tagline": "..."
  },
  "tabs": {
    "browser": "Browser",
    "comparison": "Comparison",
    "converter": "Converter",
    "statistics": "Statistics",
    "about": "About",
    "paperTypes": "Paper Types"
  },
  "search": {
    "placeholder": "Search...",
    "label": "Search:"
  },
  "filters": {
    "country": "Country:",
    "category": "Category:",
    "region": "Region:",
    "allCountries": "All Countries",
    "allCategories": "All Categories",
    "allRegions": "All Regions"
  },
  "format": {
    "name": "Format Name",
    "country": "Country",
    "size": "Size",
    "use": "Common Use",
    "category": "Category",
    "width": "Width",
    "height": "Height",
    "millimeters": "mm",
    "inches": "in",
    "aspectRatio": "Aspect Ratio",
    "measurementSystem": "Measurement System",
    "standard": "Standard",
    "notes": "Notes"
  },
  "regions": {
    "americas": "Americas",
    "europe": "Europe",
    "asiaPacific": "Asia-Pacific",
    "middleEast": "Middle East",
    "africa": "Africa",
    "oceania": "Oceania"
  }
}
```

The demo (`app/index.html`) adds two sections, `demo` (page title, labels, card and table captions, messages)
and `paperTypes` (the Paper Types tab), plus `tabs.paperTypes`. A few strings carry placeholders in curly
braces, such as `"{count} formats found"` or `"{format} ({size} mm) in every paper type"`; keep them in
every translation, because `formatMessage()` fills them in (a test checks that they survive). The names of
the 50 paper types are not here but in `specs/paper_type_translations.csv`, one column per language.

## Updating Translations

To update or add translations:

1. Edit the corresponding `translations/[langCode].json` file
2. Use dot notation to reference keys: `translate('header.title')`
3. Changes take effect immediately when the page is reloaded or language is switched

### Adding a New Language

1. Create a new JSON file: `translations/[langCode].json`
2. Copy the structure from `en.json`
3. Add the language code and its name to `LANGUAGE_NAMES` (`src/language-settings.js`, then run `node tools/build_library.js`; `LocalizationManager.LANGUAGE_NAMES` is the same object)
4. Translate the strings. Keep every key (a test checks that each file has exactly the keys of
   `en.json`); leave a string as `""` if you can't translate it yet and the page will show the
   English text

Example:

```bash
cp translations/en.json translations/ga.json
# Edit ga.json with Irish translations, then add 'ga' to LANGUAGE_NAMES
```

## Web Interface Integration

### Language Selector Dropdown

```html
<select id="languageSelect" onchange="changeLanguage(this.value)">
  <option value="en">English</option>
  <option value="es">Español</option>
  <option value="fr">Français</option>
  <option value="de">Deutsch</option>
  <option value="zh">中文</option>
  <option value="ja">日本語</option>
  <!-- ... more languages ... -->
</select>

<script>
async function changeLanguage(langCode) {
    await i18n.setLanguage(langCode);
    i18n.translatePage();
}
</script>
```

### Real-time Language Switching

```javascript
i18n.subscribe(lang => {
    // Update UI when language changes
    document.getElementById('languageSelect').value = lang;
    
    // Update country list
    updateCountryList(lang);
    
    // Update search placeholder
    document.getElementById('search').placeholder = 
        i18n.t('search.placeholder');
});
```

## Advanced Examples

### Dynamic Content Translation

```javascript
// "Large Format" -> "largeFormat", "Asia-Pacific" -> "asiaPacific", as the translation files name them
const vocabularyKey = value => value.split(/[\s/-]+/).filter(Boolean)
    .map((word, i) => (i ? word[0].toUpperCase() + word.slice(1).toLowerCase() : word.toLowerCase()))
    .join('');

// Translate data returned from API. A word the files don't have stays as it came.
function translateFormat(format) {
    return {
        ...format,
        category: i18n.t(`categories.${vocabularyKey(format.category)}`, format.category),
        region: i18n.t(`regions.${vocabularyKey(format.region)}`, format.region)
    };
}
```

### Conditional Translations

```javascript
// Get different strings based on language
document.documentElement.dir = LocalizationManager.isRtl(i18n.getLanguage()) ? 'rtl' : 'ltr';
```

### Pluralization

A text that says a number has its plural forms next to it, named after the categories of
`Intl.PluralRules`: `key_zero`, `key_one`, `key_two`, `key_few`, `key_many`. The key itself is the
"other" form, and the only one every language must have; a language adds only the forms it needs
(English and Spanish `_one`, Arabic all five, Japanese none). `translateCount(key, count)` picks the
form for the current language, and only falls back to English when the language lacks the key
altogether, so a Japanese page never shows the English singular. The forms are not counted as
separate strings, and a language may leave the number out of one of them («مقاس واحد», one sheet).

```javascript
// "1 format found" / "2 formats found"; in Arabic, six different sentences.
const text = formatMessage(i18n.translateCount('demo.resultsFormats', count), {count});
```

`tests/demo.test.js` checks that each language only uses the categories it has.

## Performance Optimization

### Caching

Translations are cached in memory after loading:

```javascript
// First call - loads from file
const text = i18n.t('header.title'); // ~async

// Subsequent calls are instant
const text2 = i18n.t('header.subtitle'); // instant
```

### Lazy Loading

```javascript
// Only load when needed
if (userSelectedLanguage === 'zh') {
    await i18n.loadLanguage('zh');
}
```

### Persistent Language Preference

The user's language preference is automatically saved to `localStorage` and restored on next visit:

```javascript
// First visit: English (default)
// User changes to Spanish: localStorage.setItem('preferredLanguage', 'es')
// Next visit: Spanish is automatically loaded
```

## Accessibility

The system includes accessibility features:

- Right-to-left (RTL) language support (Arabic, Hebrew, Farsi, Urdu)
- Language attribute on HTML element: `<html lang="en">`
- Proper text direction for RTL languages

Example:

```javascript
// LocalizationManager.RTL_LANGUAGES lists ar, he, fa and ur; only Arabic has a translation file so far.
document.documentElement.lang = i18n.getLanguage();
document.documentElement.dir = LocalizationManager.isRtl(i18n.getLanguage()) ? 'rtl' : 'ltr';
```

## Troubleshooting

### Language Not Loading

```javascript
// Check if language file exists
const isSupported = i18n.getSupportedLanguages().includes('xx');
console.log(isSupported); // false

// Falls back to English automatically
await i18n.setLanguage('xx');
// Still in English
```

### Missing Translations

```javascript
// Provide a default value
const text = i18n.t('missing.key', 'Fallback Text');
```

### Language Not Persisting

The system automatically saves to localStorage:

```javascript
// Check stored preference
console.log(localStorage.getItem('preferredLanguage'));

// Clear preference to reset
localStorage.removeItem('preferredLanguage');
```

## Examples

### Complete Application

```html
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Document Formats Database</title>
</head>
<body>
    <select id="languageSelect" onchange="changeLanguage(this.value)"></select>
    <h1 id="title" data-translate="header.title"></h1>
    <div id="app"></div>

    <script src="../app/document-formats.js"></script>
    <script>
        const i18n = new LocalizationManager('translations');

        i18n.subscribe(lang => {
            // Update select dropdown
            const select = document.getElementById('languageSelect');
            select.innerHTML = i18n.getSupportedLanguages().map(code =>
                `<option value="${code}" ${code === lang ? 'selected' : ''}>${i18n.getLanguageName(code)}</option>`
            ).join('');
        });

        async function changeLanguage(langCode) {
            await i18n.setLanguage(langCode);
            i18n.translatePage();
        }

        // Initialize
        (async () => {
            await i18n.init();
            i18n.translatePage();
            
            // Populate language selector
            const select = document.getElementById('languageSelect');
            select.innerHTML = i18n.getSupportedLanguages().map(code =>
                `<option value="${code}" ${code === i18n.getLanguage() ? 'selected' : ''}>${i18n.getLanguageName(code)}</option>`
            ).join('');
        })();
    </script>
</body>
</html>
```

## Statistics

- **Languages**: 30
- **Strings per language**: 184
- **Fully translated**: 30
- **Reviewed by a native speaker**: none yet

`tests/demo.test.js` recomputes these numbers from the translation files and fails if this section is out of date.

## Support

For additional help with the localization system:

1. Check the translation files in `translations/` directory
2. Review the `LocalizationManager` class in `src/localization.js`
3. See the `Tutorials.md` for practical examples
4. Refer to the `frontend_implementation_guide.md` for integration patterns

