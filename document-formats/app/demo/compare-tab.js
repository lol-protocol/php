// The Compare tab: a table of the formats whose names contain any of the words typed.
// Uses demo/language.js.

// The comparison table shows this many rows at most, and says so when there are more.
const COMPARE_LIMIT = 100;

class CompareTab {
    constructor(formats) {
        this.formats = formats;
        this.els = {
            compareSearch: document.getElementById('compare-search'),
            compareNote: document.getElementById('compare-note'),
            compareBody: document.getElementById('comparison-body')
        };
        this.els.compareSearch.addEventListener('input', () => this.update({announceCount: true}));
    }

    update({announceCount = false} = {}) {
        const {compareNote, compareSearch, compareBody} = this.els;
        const terms = compareSearch.value.split(/[,，、،]/).map(normalizeText).map(t => t.trim()).filter(Boolean);
        const all = terms.length === 0 ? [] : this.formats.filter(format =>
            terms.some(term => normalizeText(format.format_name).includes(term)));
        const matches = all.slice(0, COMPARE_LIMIT);

        // Say so when the table doesn't show every match, on screen and to a screen reader.
        const cut = all.length > matches.length;
        compareNote.hidden = !cut;
        compareNote.textContent = cut ? tr('demo.compareShown', {shown: num(matches.length), count: num(all.length)}) : '';
        markLang(compareNote, cut && isFallback('demo.compareShown'));
        if (announceCount && terms.length) {
            if (cut) announce(compareNote.textContent, 'demo.compareShown');
            else announce(trCount('demo.resultsFormats', all.length), 'demo.resultsFormats');
        }

        compareBody.innerHTML = matches.map(format => `
            <tr>
                <td>${escapeHtml(format.format_name)}</td>
                <td${countryLang(format.country)}>${escapeHtml(countryLabel(format.country))}</td>
                <td>${escapeHtml(num(format.width_mm))}</td>
                <td>${escapeHtml(num(format.height_mm))}</td>
                <td>${escapeHtml(format.aspect_ratio)}</td>
            </tr>
        `).join('');
    }

    refresh() { this.update(); }
}
