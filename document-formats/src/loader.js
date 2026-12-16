// FormatLoader, the list of catalog files and loadFormatCatalogs(), which loads them all and adds the region of each row.

class FormatLoader {
    constructor(csvUrl) {
        this.csvUrl = csvUrl;
        this.formats = [];
    }

    async load() {
        try {
            this.formats = await fetchCSV(this.csvUrl);
        } catch (error) {
            console.error('Error loading formats:', error);
        }
        return this.formats;
    }

}

// Usage:
// const loader = new FormatLoader('../formats/all_formats_master.csv');
// const formats = await loader.load();

// Every file listing sheet sizes, relative to app/. They share one column
// layout; the master file is left out because it only repeats their rows.
const FORMAT_CATALOG_FILES = [
    '../specs/iso_216_series.csv',
    '../countries/usa_formats.csv',
    '../countries/mexico_formats.csv',
    '../countries/europe_formats.csv',
    '../countries/japan_formats.csv',
    '../countries/china_formats.csv',
    '../countries/asia_pacific_formats.csv',
    '../countries/middle_east_africa_formats.csv',
    '../countries/other_countries_formats.csv',
    '../formats/book_formats.csv',
    '../formats/legal_documents.csv',
    '../formats/corporate_stationery_formats.csv',
    '../formats/labels_stickers_formats.csv',
    '../formats/photo_print_formats.csv',
    '../formats/specialty_papers.csv'
];

// countries/countries_200_complete.csv spells three catalog countries
// differently, and has no entry at all for two catalog "country" values
// that aren't really a single country: ISO 216 sizes are used worldwide,
// and the European catalog names the region rather than a member state.
// The country and region list the catalogs' countries are looked up in.
const COUNTRIES_FILE = '../countries/countries_200_complete.csv';

const REGION_COUNTRY_ALIASES = { USA: 'United States', UK: 'United Kingdom', UAE: 'United Arab Emirates' };
const REGION_OVERRIDES = { International: 'International', Europe: 'Europe' };

// `basePath` is the address of the folder the paths above are relative to (the app/ folder): ''
// for a page served from app/ itself, '/document-formats/app/' for any other page.
// Loads every catalog plus the country/region list in parallel, tags each
// format with its region, and reports the newest Last-Modified header seen
// (undefined if the server sends none) so a page can show when the data was
// last changed without hardcoding a date. Throws if any file can't be fetched.
const loadFormatCatalogs = async (files = FORMAT_CATALOG_FILES, basePath = '') => {
    const [catalogResponses, countriesResponse] = await Promise.all([
        Promise.all(files.map(file => fetchOk(basePath + file))),
        fetchOk(basePath + COUNTRIES_FILE)
    ]);

    const lastModified = [...catalogResponses, countriesResponse]
        .map(r => r.headers.get('last-modified'))
        .filter(Boolean)
        .map(text => new Date(text))
        .reduce((latest, date) => (!latest || date > latest ? date : latest), null);

    const [catalogTexts, countriesText] = await Promise.all([
        Promise.all(catalogResponses.map(r => r.text())),
        countriesResponse.text()
    ]);

    const countries = new Map(parseCSV(countriesText).map(c => [c.country_name, c]));
    const countryOf = (name) => countries.get(REGION_COUNTRY_ALIASES[name] ?? name);
    const regionOf = (country) => REGION_OVERRIDES[country] ?? countryOf(country)?.region ?? 'Other';
    // The ISO 3166 code, so a page can name the country in its own language
    // (Intl.DisplayNames); empty for International and Europe, which are not countries.
    const codeOf = (country) => (REGION_OVERRIDES[country] ? '' : countryOf(country)?.country_code ?? '');

    const seen = new Set();
    const formats = catalogTexts.flatMap(text => parseCSV(text)).filter(format => {
        const key = [format.format_name, format.country, format.width_mm, format.height_mm].join('|');
        if (seen.has(key)) return false;
        seen.add(key);
        return true;
    }).map(format => ({ ...format, region: regionOf(format.country), country_code: codeOf(format.country) }));

    return { formats, lastModified };
};
