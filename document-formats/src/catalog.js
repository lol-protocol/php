// Helpers over a list of formats: size similarity, one entry per sheet, format type, "did you mean" names and the not-found error.

// How alike two sheet sizes are, 0-100: the average percentage difference
// of their short sides and of their long sides. Orientation doesn't count,
// so Ledger and Tabloid (the same sheet turned) score 100.
const sizeSimilarity = (a, b) => {
    const [aShort, aLong] = [a.width_mm, a.height_mm].sort((x, y) => x - y);
    const [bShort, bLong] = [b.width_mm, b.height_mm].sort((x, y) => x - y);
    if (!(aShort > 0 && bShort > 0)) return 0;

    const shortDiff = Math.abs(aShort - bShort) / Math.max(aShort, bShort) * 100;
    const longDiff = Math.abs(aLong - bLong) / Math.max(aLong, bLong) * 100;
    return 100 - (shortDiff + longDiff) / 2;
};

// One format by name; when a name repeats, the last row stays. Same-named rows of different
// countries almost always share a size, but not all: Half Letter is 139.7×215.9 mm in the USA and
// 140×216 mm in the international list. formatChoices() keeps those apart.
const indexByName = (formats) => new Map(formats.map(f => [f.format_name, f]));

// One entry per distinct sheet, for a list a person picks from: { key, format }. The key is the
// name alone when every row with that name has the same size, and "name (country)" for each size
// when it doesn't, so the list never offers one name for two sizes.
const formatChoices = (formats) => {
    const sizesByName = new Map();
    for (const format of formats) {
        const sizes = sizesByName.get(format.format_name) ?? new Map();
        const size = `${format.width_mm}×${format.height_mm}`;
        if (!sizes.has(size)) sizes.set(size, format);
        sizesByName.set(format.format_name, sizes);
    }
    return [...sizesByName].flatMap(([name, sizes]) => sizes.size === 1
        ? [{ key: name, format: [...sizes.values()][0] }]
        : [...sizes.values()].map(format => ({ key: `${name} (${format.country})`, format })));
};

// The catalogs have no type column; it follows from the category, the same way
// import_database.php fills format_types (TYPE_BY_CATEGORY there).
const TYPE_BY_CATEGORY = {
    Envelope: 'Envelope', Book: 'Book', Label: 'Label', Sticker: 'Label',
    Card: 'Card', Legal: 'Document', Form: 'Document', Financial: 'Document'
};
const formatType = (format) => format.type || TYPE_BY_CATEGORY[format.category] || 'Paper';

// Edit distance between two names, for "did you mean" suggestions.
const editDistance = (a, b) => {
    const row = Array.from({length: b.length + 1}, (_, j) => j);
    for (let i = 1; i <= a.length; i++) {
        let diagonal = row[0];
        row[0] = i;
        for (let j = 1; j <= b.length; j++) {
            const above = row[j];
            row[j] = Math.min(row[j] + 1, row[j - 1] + 1, diagonal + (a[i - 1] === b[j - 1] ? 0 : 1));
            diagonal = above;
        }
    }
    return row[b.length];
};
const closestNames = (name, names, count = 3) => [...new Set(names)]
    .map(candidate => [candidate, editDistance(String(name).toLowerCase(), candidate.toLowerCase())])
    .sort((x, y) => x[1] - y[1] || x[0].localeCompare(y[0]))
    .slice(0, count)
    .map(([candidate]) => candidate);

// Thrown (or reported) when a format name isn't in the catalog. `suggestions`
// holds the closest names, so a typo like "A44" points at "A4".
class UnknownFormatError extends Error {
    constructor(formatName, formats = []) {
        const suggestions = closestNames(formatName, formats.map(f => f.format_name));
        super(`Format ${formatName} not found` + (suggestions.length ? ` (did you mean ${suggestions.join(', ')}?)` : ''));
        this.name = 'UnknownFormatError';
        this.formatName = formatName;
        this.suggestions = suggestions;
    }
}
