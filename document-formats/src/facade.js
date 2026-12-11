// DocumentFormats: loads the catalogs and wires every manager in one call.

// One entry point: loads the catalogs and wires every manager
// const docs = await DocumentFormats.load();
// docs.converter.convert('Letter', 'A4'); docs.specs.getPaperType('Papel bond');
// Paths are the ones the page in app/ uses; pass `only` to skip what you don't need.
class DocumentFormats {
    // `basePath`: the address of the app/ folder, when the page is not served from there. Every
    // file is looked up relative to it ('' keeps the paths as they are: '../specs/...').
    static async load({only = ['specs', 'margins', 'devices'], basePath = ''} = {}) {
        const {formats, lastModified} = await loadFormatCatalogs(FORMAT_CATALOG_FILES, basePath);
        const docs = new DocumentFormats(formats, lastModified);
        const loads = [];
        if (only.includes('specs')) loads.push(docs.specs.loadAllSpecifications(basePath || './'));
        if (only.includes('margins')) loads.push(docs.margins.load(basePath + BOOK_MARGINS_FILE));
        if (only.includes('devices')) {
            loads.push(docs.devices.loadAllDevices(...DEVICE_FILES.map(file => basePath + file)));
        }
        await Promise.all(loads);
        if (only.includes('margins')) docs.generator.setBookMargins(docs.margins.getAllMargins());
        if (only.includes('specs')) docs.validator.setPrintSpecs(docs.specs.specifications.get('technicalSpecifications') ?? []);
        return docs;
    }

    constructor(formats, lastModified) {
        this.formats = formats;
        this.lastModified = lastModified;
        this.searcher = new FormatSearcher(formats);
        this.converter = new FormatConverter(formats);
        this.generator = new DocumentGenerator(formats);
        this.validator = new FormatValidator(formats);
        this.statistics = new FormatStatistics(formats);
        this.batch = new FormatBatchProcessor(formats);
        this.specs = new SpecificationManager();
        this.margins = new BookMarginManager([]);
        this.devices = new ScreenDeviceManager();
    }
}
