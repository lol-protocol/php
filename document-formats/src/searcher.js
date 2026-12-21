// FormatSearcher: search by name, country, category and region, with translated words.

class FormatSearcher {
    constructor(formats) {
        this.formats = formats;
        this.byName = indexByName(formats);
        this.index = this.buildIndex();
        this.countryIndex = groupBy(formats, f => f.country);
        this.categoryIndex = groupBy(formats, f => f.category);
        this.dimensionCache = new Map();
    }

    buildIndex() {
        const MIN_WORD_LENGTH = 2;
        const STOP_WORDS = new Set(['a', 'an', 'the', 'for', 'and', 'or', 'in', 'to', 'of', 'is']);
        // Sin prototipo: con `{}`, la palabra «constructor» ya existe en el objeto (es la función Object) y rompe el índice.
        const index = Object.create(null);

        this.formats.forEach((format, idx) => {
            const words = searchWords([
                format.format_name,
                format.country,
                format.category,
                format.description
            ].filter(Boolean).join(' '))
            .filter(w => w.length >= MIN_WORD_LENGTH && !STOP_WORDS.has(w));

            words.forEach(word => {
                if (!index[word]) index[word] = new Set();
                index[word].add(idx);
            });
        });

        // Convert Sets to Arrays for compatibility
        Object.keys(index).forEach(word => {
            index[word] = Array.from(index[word]);
        });
        return index;
    }

    search(query) {
        const terms = searchWords(query);
        const results = new Map();

        terms.forEach(term => {
            (this.index[term] || []).forEach(idx => {
                results.set(idx, (results.get(idx) || 0) + 1);
            });
        });

        // Most matched terms first; among equals, an exact name match, then alphabetical,
        // so the order doesn't depend on the order of the CSV files.
        const wanted = normalizeText(query.trim());
        const name = (idx) => this.formats[idx].format_name;
        return Array.from(results.entries())
            .sort(([aIdx, aHits], [bIdx, bHits]) =>
                bHits - aHits ||
                (normalizeText(name(bIdx)) === wanted) - (normalizeText(name(aIdx)) === wanted) ||
                name(aIdx).localeCompare(name(bIdx)) ||
                aIdx - bIdx)
            .map(([idx]) => this.formats[idx])
            .filter(Boolean);
    }

    byCountry(country) {
        return this.countryIndex.get(country) || [];
    }

    byCategory(category) {
        return this.categoryIndex.get(category) || [];
    }

    byDimension(minWidth, maxWidth, minHeight, maxHeight) {
        const cacheKey = `${minWidth}:${maxWidth}:${minHeight}:${maxHeight}`;
        if (this.dimensionCache.has(cacheKey)) {
            return this.dimensionCache.get(cacheKey);
        }
        const result = this.formats.filter(format => {
            const w = parseFloat(format.width_mm);
            const h = parseFloat(format.height_mm);
            return w >= minWidth && w <= maxWidth && h >= minHeight && h <= maxHeight;
        });
        Object.freeze(result);
        this.dimensionCache.set(cacheKey, result);
        return result;
    }
}

// Usage:
// const searcher = new FormatSearcher(formats);
// const a4Formats = searcher.search('A4');
// const usaFormats = searcher.byCountry('USA');
// const photoFormats = searcher.byCategory('Photo');
