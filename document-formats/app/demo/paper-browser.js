// The Paper Types tab: the cards of the paper types, and the table that combines them with a sheet size.
// Uses demo/language.js and demo/lists.js.

class PaperTypeBrowser extends FilterableList {
    constructor(paperTypes, translations, sheets) {
        super(paperTypes, {
            container: document.getElementById('paper-types-container'),
            emptyKey: 'demo.noPaperTypes',
            countKey: 'demo.resultsPaperTypes'
        });
        this.paperTypes = paperTypes;
        this.translations = new Map(translations.map(row => [row.type_name, row]));
        this.sheets = sheets;
        this.cacheElements();
        this.setupEventListeners();
        this.populateFilters();
        this.render(this.paperTypes);
    }

    cacheElements() {
        this.els = {
            search: document.getElementById('paper-search-input'),
            categoryFilter: document.getElementById('paper-category-filter'),
            sizeSelect: document.getElementById('paper-size-select'),
            combinedSection: document.getElementById('paper-combined-section'),
            combinedTitle: document.getElementById('paper-combined-title'),
            combinedBody: document.getElementById('paper-combined-body')
        };
    }

    // The paper type's name in the language the page is showing.
    name(paperType) {
        return paperTypeName(paperType, this.translations.get(paperType.type_name), i18n.getLanguage());
    }

    setupEventListeners() {
        const {search, categoryFilter, sizeSelect} = this.els;

        document.addEventListener('input', (e) => {
            if (e.target === search) this.applyFilters();
        });

        document.addEventListener('change', (e) => {
            if (e.target === categoryFilter) this.applyFilters();
            else if (e.target === sizeSelect) this.updateCombined();
        });
    }

    populateFilters() {
        const {categoryFilter, sizeSelect} = this.els;
        this.categories = sortedUnique(this.paperTypes.map(p => p.category));
        fillVocabularySelect(categoryFilter, 'paperCategories', this.categories);
        fillSheetSelect(sizeSelect, this.sheets);
    }

    applyFilters(options) {
        const {search, categoryFilter} = this.els;
        const query = search.value;
        const category = categoryFilter.value;

        this.filter(p =>
            matchesQuery(query, [p.type_name, p.type_name_en, this.name(p), p.common_use, p.notes,
                p.category, vocabularyLabel('paperCategories', p.category)]) &&
            (!category || p.category === category)
        , options);
    }

    // Language of the name shown as the title: the paper type's own Spanish or English name,
    // or the translation when the language has one.
    nameLang(paperType) {
        const lang = i18n.getLanguage();
        if (lang === 'es' || lang === 'en') return lang;
        return this.translations.get(paperType.type_name)?.[lang] ? lang : 'en';
    }

    card(p) {
        const badgeSlug = (category) => String(category).toLowerCase().replace(/[^a-z0-9]+/g, '-');
        const title = this.name(p);
        // The original names stay visible, except the one already used as the title.
        const originals = [['es', p.type_name], ['en', p.type_name_en]]
            .filter(([, value]) => value !== title)
            .map(([lang, value]) => infoRow(i18n.getLanguageName(lang), value, '', ` lang="${lang}"`)).join('');
        return `
            <div class="format-card">
                <div class="format-card-header">
                    <h3 lang="${this.nameLang(p)}">${escapeHtml(title)}</h3>
                    <span class="badge badge-${badgeSlug(p.category)}"${vocabularyLang('paperCategories', p.category)}>${escapeHtml(vocabularyLabel('paperCategories', p.category))}</span>
                </div>
                <div class="format-info">
                    ${originals}
                    ${labelledRow('paperTypes.color', p.color, dataLang())}
                    ${labelledRow('paperTypes.texture', p.texture, dataLang())}
                    ${labelledRow('paperTypes.finish', p.finish, dataLang())}
                    ${labelledRow('paperTypes.weight', p.weight_gsm_range)}
                    ${labelledRow('paperTypes.commonUse', p.common_use, dataLang())}
                </div>
                <p class="paper-notes"${dataLang()}>${escapeHtml(p.notes)}</p>
            </div>`;
    }

    updateCombined() {
        const {sizeSelect, combinedSection, combinedTitle, combinedBody} = this.els;
        const sheetKey = sizeSelect.value;
        const format = this.sheets.choices.get(sheetKey);

        if (!format) {
            combinedSection.hidden = true;
            return;
        }

        combinedTitle.textContent = tr('paperTypes.combinedTitle', {format: sheetKey, size: sizeText(format)});
        combinedBody.innerHTML = this.paperTypes.map(p => `
            <tr>
                <td>${escapeHtml(this.name(p))}</td>
                <td>${escapeHtml(p.color)}</td>
                <td>${escapeHtml(p.texture)}</td>
                <td>${escapeHtml(p.weight_gsm_range)}</td>
            </tr>
        `).join('');
        combinedSection.hidden = false;
    }

    refresh() {
        fillVocabularySelect(this.els.categoryFilter, 'paperCategories', this.categories);
        fillSheetSelect(this.els.sizeSelect, this.sheets);
        super.refresh();
        this.updateCombined();
    }
}
