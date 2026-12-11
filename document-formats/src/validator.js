// FormatValidator: does a width and height match a catalog format.

class FormatValidator {
    constructor(formats) {
        this.formats = formats;
        this.byName = indexByName(formats);
        this.validateDimensions = memoize(
            (w, h, u) => this._validateDimensions(w, h, u),
            (w, h, u = 'mm') => `${w}|${h}|${u}`
        );
    }

    // Millimetres per unit, by the names a caller may use. An unknown unit is reported, not
    // taken for millimetres.
    static UNITS = { mm: 1, cm: 10, in: MM_PER_INCH, inch: MM_PER_INCH, inches: MM_PER_INCH };

    // A sheet turned (297×210) is the same sheet, so both are compared short side to long side.
    _validateDimensions(width, height, unit = 'mm') {
        const factor = FormatValidator.UNITS[String(unit).toLowerCase()];
        if (factor === undefined) {
            return {isValid: false, matches: [], message: `Unknown unit ${unit} (use mm, cm or inch)`};
        }

        const [short, long] = [width * factor, height * factor].sort((a, b) => a - b);
        const matches = this.formats.filter(f => {
            const [fShort, fLong] = [parseFloat(f.width_mm), parseFloat(f.height_mm)].sort((a, b) => a - b);
            return Math.abs(fShort - short) < 1 && Math.abs(fLong - long) < 1;
        });

        return {
            isValid: matches.length > 0,
            matches: matches,
            message: matches.length > 0
                ? `Matches: ${matches.map(m => m.format_name).join(', ')}`
                : 'No matching format found'
        };
    }

    // Rows of specs/technical_specifications.csv. A format with a row is judged by its own
    // recommended_dpi ("600-1200" -> 600 is the recommended minimum); the others by 300.
    setPrintSpecs(rows) {
        this.printSpecs = new Map(rows.map(row => [row.format_name, row]));
    }

    _dpiLimits(formatName) {
        const recommended = Number(String(this.printSpecs?.get(formatName)?.recommended_dpi ?? '').split('-')[0]) || 300;
        // Acceptable is half the recommended: 150 for 300 dpi, 300 for 600.
        return {minDpi: recommended / 2, recommendedDpi: recommended};
    }

    validateForPrinting(formatName, dpi = 300) {
        if (!this.byName.has(formatName)) {
            const error = new UnknownFormatError(formatName, this.formats);
            return { valid: false, message: error.message, suggestions: error.suggestions };
        }

        const {minDpi, recommendedDpi} = this._dpiLimits(formatName);

        return {
            valid: dpi >= minDpi,
            recommended: dpi >= recommendedDpi,
            minimumDpi: minDpi,
            recommendedDpi,
            message: dpi >= recommendedDpi
                ? 'Excellent DPI for printing'
                : dpi >= minDpi
                ? 'Acceptable for printing'
                : 'DPI too low for quality printing'
        };
    }

    getCompatibility(format1Name, format2Name) {
        const format1 = this.byName.get(format1Name);
        const format2 = this.byName.get(format2Name);
        if (!format1 || !format2) return { compatible: false };

        const compatibility = sizeSimilarity(format1, format2);

        return {
            compatible: compatibility > 90,
            compatibility: fixed(compatibility),
            recommendation: compatibility > 90
                ? 'Formats are compatible'
                : compatibility > 80
                ? 'Formats are mostly compatible'
                : 'Formats may require scaling'
        };
    }
}

// Usage:
// const validator = new FormatValidator(formats);
// const result = validator.validateDimensions(210, 297, 'mm');
// const printCheck = validator.validateForPrinting('A4', 300);
