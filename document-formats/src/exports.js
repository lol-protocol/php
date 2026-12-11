// What `require()` gives in Node. In the browser the library is a set of globals, and this is skipped.

if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        escapeHtml,
        normalizeText,
        sizeSimilarity,
        formatChoices,
        formatType,
        TYPE_BY_CATEGORY,
        MM_PER_INCH,
        mmToInches,
        inchesToMm,
        fixed,
        fetchCSV,
        indexByName,
        closestNames,
        UnknownFormatError,
        DocumentFormats,
        paperTypeName,
        formatMessage,
        FORMAT_CATALOG_FILES,
        COUNTRIES_FILE,
        loadFormatCatalogs,
        splitCSVLine,
        parseCSV,
        FormatLoader,
        FormatSearcher,
        FormatConverter,
        DocumentGenerator,
        FormatValidator,
        FormatStatistics,
        FormatBatchProcessor,
        LocalizationManager,
        BookMarginManager,
        ScreenDeviceManager,
        SpecificationManager
    };
}
