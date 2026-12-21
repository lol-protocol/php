// FormatBatchProcessor: filter formats and export them as CSV, HTML or JSON.

class FormatBatchProcessor {
    constructor(formats) {
        this.formats = formats;
        this.byName = indexByName(formats);
    }

    processMultiple(formatNames, callback) {
        return formatNames
            .map(name => this.byName.get(name))
            .filter(Boolean)
            .map(callback);
    }

    _applyFilters(filters = {}) {
        let data = this.formats;
        if (filters.country) data = data.filter(f => f.country === filters.country);
        if (filters.category) data = data.filter(f => f.category === filters.category);
        return data;
    }

    exportAsJSON(filters = {}) {
        const data = this._applyFilters(filters);
        return JSON.stringify(data, null, 2);
    }

    exportAsCSV(filters = {}) {
        const data = this._applyFilters(filters);
        if (data.length === 0) return '';

        const headers = Object.keys(data[0]);
        const csv = [headers.join(',')];

        data.forEach(row => {
            const values = headers.map(h => {
                const value = row[h];
                return typeof value === 'string' && /[",\r\n]/.test(value)
                    ? `"${value.replace(/"/g, '""')}"`
                    : value;
            });
            csv.push(values.join(','));
        });

        return csv.join('\n');
    }

    exportAsHTML(filters = {}) {
        const data = this._applyFilters(filters);
        if (data.length === 0) return '<table border="1"></table>';

        // The columns of the first row, as in exportAsCSV(), so every cell sits under its header.
        const headers = Object.keys(data[0]);
        const head = headers.map(key => `<th>${escapeHtml(key)}</th>`).join('');
        const body = data.map(row =>
            `<tr>${headers.map(key => `<td>${escapeHtml(row[key])}</td>`).join('')}</tr>`).join('');
        return `<table border="1"><thead><tr>${head}</tr></thead><tbody>${body}</tbody></table>`;
    }
}

// Usage:
// const processor = new FormatBatchProcessor(formats);
// const json = processor.exportAsJSON({ country: 'USA' });
// const csv = processor.exportAsCSV({ category: 'Book' });
// const html = processor.exportAsHTML();
