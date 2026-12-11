// DocumentGenerator: HTML and print CSS for a given page size.

class DocumentGenerator {
    constructor(formats) {
        this.formats = formats;
        this.byName = indexByName(formats);
        this.conversionCache = new Map();
    }

    _requireFormat(formatName) {
        const format = this.byName.get(formatName);
        if (!format) throw new UnknownFormatError(formatName, this.formats);
        return format;
    }

    _getFormatInCM(formatName) {
        if (this.conversionCache.has(formatName)) {
            return this.conversionCache.get(formatName);
        }

        const format = this._requireFormat(formatName);

        const result = {
            widthCm: fixed(parseFloat(format.width_mm) / 10),
            heightCm: fixed(parseFloat(format.height_mm) / 10)
        };
        this.conversionCache.set(formatName, result);
        return result;
    }

    createTemplate(formatName, content = '') {
        const format = this._requireFormat(formatName);

        return {
            title: `Document: ${formatName}`,
            format: formatName,
            dimensions: {
                width: parseFloat(format.width_mm),
                height: parseFloat(format.height_mm),
                unit: 'mm'
            },
            margins: this.getRecommendedMargins(format),
            content: content,
            metadata: {
                created: new Date().toISOString(),
                version: '1.0'
            }
        };
    }

    // Book margins (formats/book_margins.csv rows), by book format. Left is the inner margin
    // and right the outer one, as the database import stores them. Formats that have a row
    // use it; the others get the general margins below.
    setBookMargins(rows) {
        this.bookMargins = new Map(rows.map(row => [row.book_format, row]));
    }

    getRecommendedMargins(format) {
        const book = this.bookMargins?.get(format.format_name);
        if (book) {
            return {top: book.top_mm, bottom: book.bottom_mm, left: book.inner_mm, right: book.outer_mm};
        }

        const margins = {
            top: 20,
            bottom: 20,
            left: 20,
            right: 20
        };

        // Adjust for different formats. No shipped catalog has the category 'Business' today; the
        // branch stays for catalogs that do (a test covers it).
        if (format.category === 'Business') {
            margins.top = 25;
            margins.bottom = 25;
        } else if (format.category === 'Legal') {
            margins.left = 25;
            margins.right = 25;
        }

        return margins;
    }

    // The page size and margins both print outputs use: the margins are the recommended ones for
    // the format, and the printable area is what is left inside them.
    _pageBox(formatName) {
        const dims = this._getFormatInCM(formatName);
        const m = this.getRecommendedMargins(this._requireFormat(formatName));
        return {
            size: `${dims.widthCm}cm ${dims.heightCm}cm`,
            margin: `${m.top}mm ${m.right}mm ${m.bottom}mm ${m.left}mm`,
            printableWidthCm: fixed(dims.widthCm - (m.left + m.right) / 10),
            printableHeightCm: fixed(dims.heightCm - (m.top + m.bottom) / 10)
        };
    }

    generateHTML(formatName, title = '', body = '') {
        const page = this._pageBox(formatName);

        return `
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>${escapeHtml(title || formatName)}</title>
    <style>
        @page {
            size: ${page.size};
            margin: ${page.margin};
        }
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <h1>${escapeHtml(title)}</h1>
    ${body /* caller-supplied markup, inserted as-is */}
</body>
</html>
        `;
    }

    // The page margin already leaves the printable area, so the body takes exactly that and
    // has no padding of its own (it used to add 2 cm of padding inside a 2 cm page margin).
    generatePrintCSS(formatName) {
        const page = this._pageBox(formatName);

        return `
@media print {
    @page {
        size: ${page.size};
        margin: ${page.margin};
    }

    body {
        margin: 0;
        padding: 0;
        width: ${page.printableWidthCm}cm;
        height: ${page.printableHeightCm}cm;
    }
}
        `;
    }
}

// Usage:
// const generator = new DocumentGenerator(formats);
// const template = generator.createTemplate('A4', 'My content');
// const html = generator.generateHTML('Letter', 'My Document', '<p>Content here</p>');
