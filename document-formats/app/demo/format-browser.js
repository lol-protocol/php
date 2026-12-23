// The Browser tab: the cards of the formats, their filters and order, and the CSV download.
// Uses demo/language.js, demo/actions.js and demo/lists.js.

// Sizes run from 24 mm slides to 1.4 m posters: draw every sheet with its longest side at 100.
const formatPreviewSVG = (format) => {
    const scale = 100 / Math.max(format.width_mm, format.height_mm);
    const w = format.width_mm * scale;
    const h = format.height_mm * scale;
    const label = escapeHtml(tr('demo.proportions', {name: format.format_name}));

    return `
        <svg viewBox="0 0 ${w} ${h}" role="img" aria-label="${label}">
            <rect x="1" y="1" width="${w - 2}" height="${h - 2}"
                  fill="white" stroke="#999" stroke-width="1"/>
        </svg>
    `;
};

// The card of a format in the Browser tab.
const formatCard = (format) => `
    <div class="format-card">
        <div class="format-card-header">
            <h3>${escapeHtml(format.format_name)}</h3>
            <span class="badge badge-${escapeHtml(String(format.category).toLowerCase())}"${vocabularyLang('categories', format.category)}>${escapeHtml(vocabularyLabel('categories', format.category))}</span>
        </div>
        <div class="format-info">
            ${labelledRow('demo.cardCountry', countryLabel(format.country), countryLang(format.country))}
            ${labelledRow('demo.cardSizeMm', `${num(format.width_mm)} × ${num(format.height_mm)}`)}
            ${labelledRow('demo.cardSizeIn', `${num(format.width_inches)}" × ${num(format.height_inches)}"`)}
            ${labelledRow('demo.cardAspect', format.aspect_ratio)}
        </div>
        <div class="format-preview">
            ${formatPreviewSVG(format)}
        </div>
    </div>
`;

// How the Browser tab can order its cards. Ties keep the catalog order (sort is stable).
const FORMAT_SORTS = {
    name: (a, b) => a.format_name.localeCompare(b.format_name, i18n.getLanguage()),
    width: (a, b) => a.width_mm - b.width_mm,
    height: (a, b) => a.height_mm - b.height_mm,
    area: (a, b) => a.width_mm * a.height_mm - b.width_mm * b.height_mm
};

class FormatBrowser extends FilterableList {
    constructor(formats) {
        super(formats, {
            container: document.getElementById('formats-container'),
            emptyKey: 'messages.noResults',
            countKey: 'demo.resultsFormats'
        });
        this.formats = formats;
        this.statistics = new FormatStatistics(formats);
        this.cacheElements();
        this.setupEventListeners();
        this.populateFilters();
        this.updateStats();
        this.render(this.formats);
    }

    cacheElements() {
        this.els = {
            search: document.getElementById('search-input'),
            countryFilter: document.getElementById('country-filter'),
            categoryFilter: document.getElementById('category-filter'),
            regionFilter: document.getElementById('region-filter'),
            sortSelect: document.getElementById('sort-select'),
            sortReverse: document.getElementById('sort-reverse'),
            resetBtn: document.getElementById('reset-btn'),
            downloadBtn: document.getElementById('download-btn'),
            totalFormats: document.getElementById('total-formats'),
            totalCountries: document.getElementById('total-countries'),
            totalCategories: document.getElementById('total-categories')
        };
    }

    setupEventListeners() {
        const {search, countryFilter, categoryFilter, regionFilter, sortSelect, sortReverse, resetBtn, downloadBtn} = this.els;

        document.addEventListener('change', (e) => {
            if (e.target === countryFilter || e.target === categoryFilter || e.target === regionFilter) {
                this.filterFormats();
            } else if (e.target === sortSelect) {
                this.filterFormats({announceCount: false});
            }
        });

        document.addEventListener('input', (e) => {
            if (e.target === search) this.filterFormats();
        });

        resetBtn.addEventListener('click', () => {
            search.value = '';
            countryFilter.value = '';
            categoryFilter.value = '';
            regionFilter.value = '';
            sortSelect.value = '';
            sortReverse.setAttribute('aria-pressed', 'false');
            this.filterFormats();
        });

        sortReverse.addEventListener('click', () => {
            sortReverse.setAttribute('aria-pressed', String(sortReverse.getAttribute('aria-pressed') !== 'true'));
            this.filterFormats({announceCount: false});
        });

        downloadBtn.addEventListener('click', () => {
            // UTF-8 byte order mark first, so a spreadsheet opens accents and kanji correctly.
            downloadText(`${tr('demo.csvFilename')}.csv`,
                '\uFEFF' + new FormatBatchProcessor(this.shown).exportAsCSV(), 'text/csv;charset=utf-8');
        });
    }

    populateFilters() {
        this.vocabularyValues = {
            countries: sortedUnique(this.formats.map(f => f.country)),
            categories: sortedUnique(this.formats.map(f => f.category)),
            regions: sortedUnique(this.formats.map(f => f.region))
        };
        this.fillVocabularyFilters();
    }

    // The category and region lists, in the language of the page and in its alphabetical order.
    // The option value stays the CSV's word, because that is what the formats are compared with.
    fillVocabularyFilters() {
        const {countryFilter, categoryFilter, regionFilter} = this.els;
        fillLabelledSelect(countryFilter, this.vocabularyValues.countries, countryLabel);
        fillVocabularySelect(categoryFilter, 'categories', this.vocabularyValues.categories);
        fillVocabularySelect(regionFilter, 'regions', this.vocabularyValues.regions);
    }

    filterFormats(options) {
        const {search, countryFilter, categoryFilter, regionFilter, sortSelect, sortReverse} = this.els;
        const query = search.value;
        const country = countryFilter.value;
        const category = categoryFilter.value;
        const region = regionFilter.value;
        this.compare = FORMAT_SORTS[sortSelect.value] ?? null;
        this.reverse = sortReverse.getAttribute('aria-pressed') === 'true';

        this.filter(format =>
            matchesQuery(query, [format.format_name, format.description, format.common_use,
                format.country, format.category, format.region,
                // What the page shows in its own language is searchable too.
                countryLabel(format.country), vocabularyLabel('categories', format.category),
                vocabularyLabel('regions', format.region)]) &&
            (!country || format.country === country) &&
            (!category || format.category === category) &&
            (!region || format.region === region)
        , options);
    }

    // The download button saves what is on screen, so it has nothing to save when nothing is.
    render(formats) {
        super.render(formats);
        this.els.downloadBtn.disabled = formats.length === 0;
    }

    card(format) { return formatCard(format); }

    updateStats() {
        const {totalFormats, totalCountries, totalCategories} = this.els;
        const stats = this.statistics.getStats();
        totalFormats.textContent = stats.totalFormats;
        totalCountries.textContent = stats.totalCountries;
        totalCategories.textContent = stats.totalCategories;
    }

    // After a language change: the option labels, and the cards that JavaScript wrote
    // with words in them (a name sort also depends on the language).
    refresh() {
        this.fillVocabularyFilters();
        this.filterFormats({announceCount: false});
    }
}
