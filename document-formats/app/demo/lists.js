// The selects and the filterable lists of cards that the tabs share. Uses demo/language.js.

// One <option> per entry: [value, label] pairs, optionally with a placeholder already in the select.
const addOptions = (select, entries) => {
    for (const [value, label] of entries) {
        const option = document.createElement('option');
        option.value = value;
        option.textContent = label;
        select.appendChild(option);
    }
};
const sortedUnique = (values) => [...new Set(values.filter(Boolean))].sort((a, b) => a.localeCompare(b));

// Fills a select with the given data values, labelled in the language of the page and sorted in
// its alphabetical order. The first option (the "all" one) stays; so does the current choice.
const fillLabelledSelect = (select, values, labelOf, sortOf = labelOf) => {
    const selected = select.value;
    while (select.options.length > 1) select.remove(1);
    addOptions(select, [...values].sort((a, b) => sortOf(a).localeCompare(sortOf(b), i18n.getLanguage()))
        .map(value => [value, labelOf(value)]));
    select.value = selected;
};
// The sheets, labelled "A4 (210×297 mm)" in the numbers of the page and ordered by name.
const fillSheetSelect = (select, sheets) => fillLabelledSelect(select, sheets.choices.keys(),
    key => `${key} (${sizeText(sheets.choices.get(key))} ${mm()})`, key => key);
const fillVocabularySelect = (select, group, values) =>
    fillLabelledSelect(select, values, value => vocabularyLabel(group, value));

// The sheets a person can pick in the converter and the Paper Types tab: one per distinct size,
// keyed by name, or by "name (country)" when one name means two sizes (formatChoices()).
const sheetChoices = (formats) => {
    const choices = new Map(formatChoices(formats).map(({key, format}) => [key, format]));
    const keyOfSize = new Map([...choices].map(([key, f]) => [`${f.format_name}|${f.width_mm}×${f.height_mm}`, key]));
    return {
        choices,
        keyOf: (format) => keyOfSize.get(`${format.format_name}|${format.width_mm}×${format.height_mm}`),
        // An address written before a name was split ("from=Half Letter") still finds a sheet.
        resolve: (value) => (choices.has(value) ? value : [...choices.keys()].find(key => key.startsWith(`${value} (`)) ?? '')
    };
};

// The query is looked up inside any of these texts, ignoring case and Latin accents.
const matchesQuery = (query, texts) => {
    const wanted = normalizeText(query);
    return !wanted || texts.some(text => normalizeText(text).includes(wanted));
};

// A list of cards that a search box and some selects narrow down. The page draws it,
// announces how many are left, and redraws it when the language changes.
class FilterableList {
    constructor(items, {container, emptyKey, countKey}) {
        this.items = items;
        this.shown = items;
        this.container = container;
        this.emptyKey = emptyKey;
        this.countKey = countKey;
    }

    // Subclasses return the HTML of one card.
    card(item) { throw new Error('card() is not implemented'); }

    render(items) {
        this.shown = items;
        this.container.innerHTML = items.length === 0
            ? `<div class="no-results">
                    <div class="no-results-icon" aria-hidden="true">🔍</div>
                    <p${fallbackLang(this.emptyKey)}>${escapeHtml(tr(this.emptyKey))}</p>
                </div>`
            : items.map(item => this.card(item)).join('');
    }

    // Keeps what the predicate accepts, draws it and tells the live region the count
    // (not when the filters are restored from the URL: nobody asked for them just now).
    filter(accepts, {announceCount = true} = {}) {
        let filtered = this.items.filter(accepts);
        if (this.compare) filtered = [...filtered].sort(this.compare);
        if (this.reverse) filtered = [...filtered].reverse();
        this.render(filtered);
        if (announceCount) announce(trCount(this.countKey, filtered.length), this.countKey);
    }

    refresh() { this.render(this.shown); }
}

// A row of a card: its label and its value. labelLang and valueLang are lang attributes, for the texts
// that are not in the language of the page.
const infoRow = (label, value, labelLang, valueLang) => `
    <div class="info-row">
        <span class="info-label"${labelLang}>${escapeHtml(label)}</span>
        <span class="info-value"${valueLang}>${escapeHtml(value)}</span>
    </div>`;
// The same row with a label from the translation files.
const labelledRow = (labelKey, value, valueLang = '') =>
    infoRow(tr(labelKey), value, fallbackLang(labelKey), valueLang);
