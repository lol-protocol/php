// FormatConverter: compare two formats, find the closest ones and the equivalents of one.

class FormatConverter {
    constructor(formats) {
        this.formats = formats;
        this.byName = indexByName(formats);
        /** @deprecated since 2026-11: looks a sheet up by name, which can mean two sizes; use compare() or closestTo(). */
        this.calculateSimilarity = memoize(
            (f1Name, f2Name) => this._calcSimilarity(f1Name, f2Name),
            (f1, f2) => [f1, f2].sort().join('|')
        );
    }

    /** @deprecated since 2026-11: only calculateSimilarity() uses it, and findEquivalents() no longer does. */
    _calcSimilarity(f1Name, f2Name) {
        const f1 = this.byName.get(f1Name);
        const f2 = this.byName.get(f2Name);
        if (!f1 || !f2) return 0;
        return Math.round(sizeSimilarity(f1, f2));
    }

    // Every other sheet, closest in size first: [{format, similarity}]. Rows of the same name and
    // size (the same sheet listed by several countries) are left out.
    closestTo(sheet) {
        return this.formats
            .filter(f => f.width_mm && f.height_mm &&
                !(f.format_name === sheet.format_name && f.width_mm === sheet.width_mm && f.height_mm === sheet.height_mm))
            .map(format => ({ format, similarity: Math.round(sizeSimilarity(sheet, format)) }))
            .sort((a, b) => b.similarity - a.similarity);
    }

    // The sheets of other names that are at least `threshold` % alike, closest first. A name that
    // means two sizes (see formatChoices) is looked up for each size, and a candidate listed by
    // several countries with the same size appears once, with the first country that lists it.
    findEquivalents(formatName, threshold = 90) {
        const own = formatChoices(this.formats.filter(f => f.format_name === formatName && f.width_mm && f.height_mm));
        const best = new Map();
        for (const {format: sheet} of own) {
            for (const item of this.closestTo(sheet)) {
                const {format} = item;
                if (item.similarity < threshold) break;
                if (format.format_name === formatName) continue;
                const key = `${format.format_name}|${format.width_mm}×${format.height_mm}`;
                if ((best.get(key)?.similarity ?? -1) < item.similarity) best.set(key, item);
            }
        }

        return [...best.values()].sort((a, b) => b.similarity - a.similarity).map(item => ({
            name: item.format.format_name,
            country: item.format.country,
            similarity: item.similarity,
            dimensions: {
                mm: `${item.format.width_mm}×${item.format.height_mm}`,
                inches: `${item.format.width_inches}"×${item.format.height_inches}"`
            }
        }));
    }

    convert(fromName, toName) {
        const from = this.byName.get(fromName);
        const to = this.byName.get(toName);
        if (!from || !to) return null;
        return this.compare(from, to);
    }

    // Like convert(), for two rows rather than two names: a name can mean two sizes
    // (see formatChoices), and then only the row says which one.
    compare(from, to) {
        if (!from.width_mm || !to.width_mm) return null;
        const fromName = from.format_name;
        const toName = to.format_name;

        // The same sheet turned (Ledger and Tabloid) differs by nothing: `to` is compared in the
        // orientation of `from`, as sizeSimilarity() already does.
        const rotated = (from.width_mm >= from.height_mm) !== (to.width_mm >= to.height_mm);
        const [toWidth, toHeight] = rotated ? [to.height_mm, to.width_mm] : [to.width_mm, to.height_mm];
        const similarity = Math.round(sizeSimilarity(from, to));
        const widthDiff = Math.abs(from.width_mm - toWidth);
        const heightDiff = Math.abs(from.height_mm - toHeight);

        return {
            from: fromName,
            to: toName,
            similarity: similarity,
            rotated,
            fromSize: {
                mm: `${from.width_mm}×${from.height_mm}`,
                inches: `${from.width_inches}"×${from.height_inches}"`
            },
            toSize: {
                mm: `${to.width_mm}×${to.height_mm}`,
                inches: `${to.width_inches}"×${to.height_inches}"`
            },
            differences: {
                width: fixed(widthDiff),
                height: fixed(heightDiff)
            }
        };
    }
}

// Usage:
// const converter = new FormatConverter(formats);
// const conversion = converter.convert('Letter', 'A4');
// const equivalents = converter.findEquivalents('A4', 90);
