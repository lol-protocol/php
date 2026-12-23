// The Converter tab: two sheets compared, and the closest sheets to the first.
// Uses demo/language.js and demo/lists.js.

class ConverterTab {
    // sheets: the sheets both selects offer (sheetChoices()).
    constructor(formats, sheets) {
        this.converter = new FormatConverter(formats);
        this.sheets = sheets;
        this.els = {
            fromFormat: document.getElementById('from-format'),
            toFormat: document.getElementById('to-format'),
            equivalents: document.getElementById('equivalents'),
            equivalentsTitle: document.getElementById('equivalents-title'),
            equivalentsList: document.getElementById('equivalents-list'),
            result: document.getElementById('conversion-result'),
            info: document.getElementById('conversion-info'),
            fill: document.getElementById('equivalence-fill')
        };
        this.setupEventListeners();
        this.fillSheetSelects();
    }

    setupEventListeners() {
        const {fromFormat, toFormat, equivalentsList} = this.els;
        fromFormat.addEventListener('change', () => this.update());
        toFormat.addEventListener('change', () => this.update());

        // A closest format becomes the target: the change event redraws the converter and the address.
        equivalentsList.addEventListener('click', (e) => {
            const button = e.target.closest('.equivalent-btn');
            if (!button) return;
            toFormat.value = button.dataset.format;
            toFormat.dispatchEvent(new Event('change', {bubbles: true}));
            toFormat.focus();
        });
    }

    fillSheetSelects() {
        fillSheetSelect(this.els.fromFormat, this.sheets);
        fillSheetSelect(this.els.toFormat, this.sheets);
    }

    // The five sheets closest in size to the one chosen as origin, each a button that makes it the
    // target. A sheet listed by several countries appears once (one entry per choice of the select).
    updateEquivalents(fromKey) {
        const {equivalents, equivalentsTitle, equivalentsList} = this.els;
        const sheet = this.sheets.choices.get(fromKey);
        if (!sheet) {
            equivalents.hidden = true;
            return;
        }
        const seen = new Set([fromKey]);
        const closest = this.converter.closestTo(sheet)
            .map(({format, similarity}) => ({key: this.sheets.keyOf(format), format, similarity}))
            .filter(e => e.key && !seen.has(e.key) && seen.add(e.key))
            .slice(0, 5);
        equivalentsTitle.textContent = tr('demo.closestTitle', {format: fromKey});
        equivalentsList.innerHTML = closest.map(e => `
            <li>
                <button type="button" class="equivalent-btn" data-format="${escapeHtml(e.key)}"
                        aria-label="${escapeHtml(tr('demo.useAsTarget', {format: e.key, percent: num(e.similarity)}))}">
                    <strong>${escapeHtml(e.key)}</strong>
                    <span class="equivalent-size">${escapeHtml(sizeText(e.format))} ${escapeHtml(mm())} · <span${countryLang(e.format.country)}>${escapeHtml(countryLabel(e.format.country))}</span></span>
                    — ${escapeHtml(num(e.similarity))}%
                </button>
            </li>`).join('');
        equivalents.hidden = closest.length === 0;
    }

    update() {
        const {fromFormat, toFormat, result, info, fill} = this.els;
        const fromKey = fromFormat.value;
        const toKey = toFormat.value;
        this.updateEquivalents(fromKey);

        const from = this.sheets.choices.get(fromKey);
        const to = this.sheets.choices.get(toKey);
        const conversion = from && to ? this.converter.compare(from, to) : null;
        if (!conversion) {
            result.classList.remove('show');
            return;
        }

        // In a right-to-left page the arrow points left, towards the target; <bdi> keeps each
        // Latin name and size in one piece inside the Arabic sentence.
        const arrow = document.documentElement.dir === 'rtl' ? '←' : '→';
        info.innerHTML = `
            <p><bdi><strong>${escapeHtml(fromKey)}</strong> (${escapeHtml(sizeText(from))} ${escapeHtml(mm())})</bdi>
                ${arrow} <bdi><strong>${escapeHtml(toKey)}</strong> (${escapeHtml(sizeText(to))} ${escapeHtml(mm())})</bdi></p>
            <p class="similarity-note">
                ${escapeHtml(tr('demo.similarity', {percent: num(conversion.similarity)}))}
            </p>
        `;

        fill.style.width = conversion.similarity + '%';
        fill.textContent = `${num(conversion.similarity)}%`;
        result.classList.add('show');
    }

    refresh() {
        this.fillSheetSelects();
        this.update();
    }
}
