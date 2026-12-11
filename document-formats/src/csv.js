// The CSV reader: splits lines and records (quotes, line breaks), converts numeric columns and fetches a file.

// Splits one CSV line respecting double-quoted fields, so a quoted value
// like "Cyprus, Northern" or an escaped "" isn't torn apart on its comma.
// As in Excel and Python's csv, a quote only opens a quoted field at the
// start of the field: the inch mark in `Tablet 10"` stays literal.
const splitCSVLine = (line) => {
    const values = [];
    let current = '';
    let inQuotes = false;

    for (let i = 0; i < line.length; i++) {
        const char = line[i];

        if (inQuotes) {
            if (char === '"' && line[i + 1] === '"') {
                current += '"';
                i++;
            } else if (char === '"') {
                inQuotes = false;
            } else {
                current += char;
            }
        } else if (char === '"' && current === '') {
            inQuotes = true;
        } else if (char === ',') {
            values.push(current);
            current = '';
        } else {
            current += char;
        }
    }
    values.push(current);
    return values;
};

// CSV Parser - shared across all managers with smart type conversion
const NUMERIC_FIELDS = new Set([
    'width_mm', 'height_mm', 'width_inches', 'height_inches', 'ppi', 'cost_factor',
    'durability_rating', 'page_range_min', 'page_range_max', 'year',
    'screen_size_inches',
    'resolution_width', 'resolution_height', 'release_year', 'refresh_hz',
    'top_mm', 'bottom_mm', 'inner_mm', 'outer_mm',
    'top_inches', 'bottom_inches', 'inner_inches', 'outer_inches'
]);
// Records are cut at line breaks outside quotes, so a quoted field may hold a line break
// (PHP's fgetcsv(), which the importer uses, reads the same file the same way). A quote opens
// a quoted field only at the start of a field, as in splitCSVLine(): the inch mark in
// `Tablet 10"` is plain text.
const splitCSVRecords = (text) => {
    const records = [];
    let current = '';
    let inQuotes = false;
    let fieldStart = true;
    for (let i = 0; i < text.length; i++) {
        const char = text[i];
        if (inQuotes) {
            if (char === '"' && text[i + 1] === '"') {
                current += '""';
                i++;
                continue;
            }
            if (char === '"') inQuotes = false;
            current += char;
            continue;
        }
        if (char === '\n') {
            records.push(current);
            current = '';
            fieldStart = true;
            continue;
        }
        if (char === '"' && fieldStart) inQuotes = true;
        fieldStart = char === ',';
        current += char;
    }
    records.push(current);
    return records;
};

const parseCSV = (text, numericFields = NUMERIC_FIELDS) => {
    const lines = splitCSVRecords(text.trim());
    const headers = splitCSVLine(lines[0]).map(h => h.trim());
    // A blank line is no record (the PHP importer skips it too, with `$values === [null]`):
    // without this it would become a format with every field empty.
    return lines.slice(1).filter(line => line.trim() !== '').map(line => {
        const values = splitCSVLine(line);
        const obj = {};
        headers.forEach((header, i) => {
            const value = values[i]?.trim() || '';
            // Placeholders like "N/A" or "100+" stay text instead of becoming NaN.
            const isNumber = value !== '' && !Number.isNaN(Number(value));
            obj[header] = numericFields.has(header) && isNumber ? Number(value) : value;
        });
        return obj;
    });
};

// Fetches a CSV file and parses it. Unlike a bare fetch, a 404 or a server error
// stops here with the path in the message, instead of the error page being read as rows.
const fetchOk = async (url, options) => {
    const response = await fetch(url, options);
    if (!response.ok) throw new Error(`HTTP ${response.status} for ${url}`);
    return response;
};
const fetchCSV = async (url) => parseCSV(await (await fetchOk(url)).text());
