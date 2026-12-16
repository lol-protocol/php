// BookMarginManager: typical margins per book format.

const BOOK_MARGINS_FILE = '../formats/book_margins.csv';

class BookMarginManager {
    constructor(margins) {
        this.margins = margins;
    }

    async load(csvPath = BOOK_MARGINS_FILE) {
        try {
            this.margins = await fetchCSV(csvPath);
        } catch (error) {
            console.error('Error loading book margins:', error);
        }
    }

    getMargins(bookFormat) {
        return this.margins.find(m => m.book_format === bookFormat) ?? null;
    }

    getAllMargins() {
        return this.margins;
    }

    calculatePrintableArea(bookFormat, width_mm, height_mm) {
        const margins = this.getMargins(bookFormat);
        if (!margins) return null;
        const inches = (mm) => fixed(mmToInches(mm), 2);

        return {
            format: bookFormat,
            totalSize: { mm: `${width_mm}×${height_mm}` },
            margins: {
                top: margins.top_mm,
                bottom: margins.bottom_mm,
                inner: margins.inner_mm,
                outer: margins.outer_mm
            },
            printableArea: {
                mm: `${width_mm - margins.inner_mm - margins.outer_mm}×${height_mm - margins.top_mm - margins.bottom_mm}`,
                inches: `${inches(width_mm - margins.inner_mm - margins.outer_mm)}"×${inches(height_mm - margins.top_mm - margins.bottom_mm)}"`
            }
        };
    }
}

// Usage:
// const bookMargins = new BookMarginManager([]);
// await bookMargins.load('../formats/book_margins.csv');
// const tradeMargins = bookMargins.getMargins('Trade Paperback');
// const printable = bookMargins.calculatePrintableArea('Trade Paperback', 152, 228);
