// The demo page (index.html): starts it, and joins the tabs of demo/, the address and the language.
// Loaded last: it uses the globals of document-formats.js, tabs.js, url-state.js and demo/*.js.

// The catalogs could not be read: what failed, and how to serve the page.
const showLoadError = (container, error) => {
    const code = (text) => `<code>${escapeHtml(text)}</code>`;
    container.innerHTML = `
        <div class="no-results">
            <p${fallbackLang('demo.loadError')}>${escapeHtml(tr('demo.loadError', {message: error.message}))}</p>
            <p${fallbackLang('demo.loadErrorHelp')}>${formatMessage(escapeHtml(i18n.t('demo.loadErrorHelp')), {
                command: code('python3 -m http.server'),
                folder: code('document-formats/'),
                address: code('http://localhost:8000/app/')
            })}</p>
        </div>
    `;
};

document.addEventListener('DOMContentLoaded', async () => {
    let tabPanels = [];     // what draws words of its own and has to redraw them in another language
    let formatBrowser = null;
    let lastModified = null;
    let loadError = null;
    let restoring = true;   // until the URL's state is applied, the URL is not rewritten
    const languageSelect = document.getElementById('language-select');
    const container = document.getElementById('formats-container');
    const urlState = decodeState(location.hash);

    const saveState = () => { if (!restoring) savePageState(); };
    document.addEventListener('input', saveState);
    document.addEventListener('change', saveState);
    // The reset button empties the fields in its own click handler, which runs after this one.
    document.getElementById('reset-btn').addEventListener('click', () => setTimeout(saveState));
    document.getElementById('sort-reverse').addEventListener('click', () => setTimeout(saveState));

    const tabs = new Tabs(document.querySelectorAll('.tab-btn'), document.querySelectorAll('.tab-content'), {
        isRtl: () => document.documentElement.dir === 'rtl',
        onSelect: saveState
    });
    tabs.attach(document);
    if (urlState.tab) tabs.select(urlState.tab);

    const showAbout = () => {
        const stats = formatBrowser?.statistics.getStats();
        showAboutCounts(stats?.totalFormats, stats?.totalCountries);
        if (formatBrowser) showUpdated(lastModified);
    };

    // Redraw the page in the language that just loaded: the words of the HTML, and the
    // cards and tables that JavaScript draws.
    const applyLanguage = () => {
        translateDocument();
        languageSelect.value = i18n.getLanguage();
        if (loadError) showLoadError(container, loadError);
        tabPanels.forEach(panel => panel.refresh());
        showAbout();
        saveState();
    };

    setupLanguageSelect(languageSelect);
    setupCopyButton(document.getElementById('copy-link'));
    i18n.subscribe(applyLanguage);
    chooseLanguage(urlState.lang);
    await i18n.init();
    applyLanguage();

    container.innerHTML = `<p class="no-results">${escapeHtml(tr('messages.loading'))}</p>`;

    let formats;
    try {
        ({formats, lastModified} = await loadFormatCatalogs());
    } catch (error) {
        loadError = error;
        showLoadError(container, loadError);
        return;
    }

    for (const format of formats) if (format.country_code) countryCodes.set(format.country, format.country_code);
    const sheets = sheetChoices(formats);
    formatBrowser = new FormatBrowser(formats);
    const compareTab = new CompareTab(formats);
    const converterTab = new ConverterTab(formats, sheets);
    tabPanels = [formatBrowser, compareTab, converterTab];
    showAbout();

    const specs = new SpecificationManager();
    await specs.loadAllSpecifications();
    const paperBrowser = new PaperTypeBrowser(
        specs.getAllPaperTypes(), specs.specifications.get('paperTypeTranslations') ?? [], sheets);
    tabPanels.push(paperBrowser);

    // Now that every list has its options, put back what the URL says.
    restoreFields(urlState, sheets);
    const quiet = {announceCount: false};
    formatBrowser.filterFormats(quiet);
    compareTab.update();
    converterTab.update();
    paperBrowser.applyFilters(quiet);
    paperBrowser.updateCombined();
    restoring = false;
    saveState();
});
