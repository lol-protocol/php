// What the address of the page keeps: the tab, the language (when it isn't English) and every search box
// and filter. Uses url-state.js and demo/language.js.

// Each piece of state kept in the URL, and the field it comes from.
const STATE_FIELDS = {
    q: 'search-input', country: 'country-filter', category: 'category-filter', region: 'region-filter',
    compare: 'compare-search', from: 'from-format', to: 'to-format', sort: 'sort-select',
    pq: 'paper-search-input', pcat: 'paper-category-filter', size: 'paper-size-select'
};

const sortReverseButton = () => document.getElementById('sort-reverse');

const readPageState = () => {
    const activeTab = document.querySelector('.tab-btn.active')?.dataset.tab;
    const state = {lang: i18n.getLanguage() === 'en' ? '' : i18n.getLanguage(),
        tab: activeTab === 'browser' ? '' : activeTab};
    for (const [key, id] of Object.entries(STATE_FIELDS)) state[key] = document.getElementById(id).value;
    state.desc = sortReverseButton().getAttribute('aria-pressed') === 'true' ? '1' : '';
    return state;
};

const savePageState = () => {
    const hash = encodeState(readPageState());
    history.replaceState(null, '', hash ? `#${hash}` : location.pathname + location.search);
};

// Puts back in the fields what the address says, once every list has its options.
const restoreFields = (urlState, sheets) => {
    for (const [key, id] of Object.entries(STATE_FIELDS)) {
        if (urlState[key] === undefined) continue;
        // The sheet lists may have split a name into "name (country)" since the address was written.
        const value = ['from', 'to', 'size'].includes(key) ? sheets.resolve(urlState[key]) : urlState[key];
        document.getElementById(id).value = value;
    }
    if (urlState.desc === '1') sortReverseButton().setAttribute('aria-pressed', 'true');
};
