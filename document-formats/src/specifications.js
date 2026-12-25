// SpecificationManager: the specs/ CSV files (bindings, folds, color spaces, paper types…).

class SpecificationManager {
    static SPECS = {
        bindingStyles: { file: '../specs/binding_styles.csv', key: 'binding_style' },
        foldCompatibility: { file: '../specs/fold_compatibility.csv', key: 'source_format' },
        pixelDensity: { file: '../devices/pixel_density_guide.csv', key: 'device_type' },
        videoResolutions: { file: '../devices/video_resolutions.csv', key: 'resolution_name' },
        colorSpaces: { file: '../specs/color_spaces.csv', key: 'color_space' },
        fontSizes: { file: '../specs/minimum_font_sizes.csv', key: 'format' },
        wcagContrast: { file: '../specs/wcag_contrast.csv', key: 'element_type' },
        formatEquivalence: { file: '../specs/format_equivalence_matrix.csv', key: 'source_format' },
        regionalCompatibility: { file: '../specs/regional_compatibility.csv', key: 'region' },
        standardsReference: { file: '../specs/standards_reference.csv', key: 'format_name' },
        technicalSpecifications: { file: '../specs/technical_specifications.csv', key: 'format_name' },
        paperTypes: { file: '../specs/paper_types.csv', key: 'type_name' },
        paperTypeTranslations: { file: '../specs/paper_type_translations.csv', key: 'type_name' }
    };

    constructor() {
        this.specifications = new Map();
        this.indexes = new Map();
        this.cache = new Map();
    }

    async loadAllSpecifications(basePath = './') {
        const specs = Object.entries(SpecificationManager.SPECS);
        await Promise.all(specs.map(([name, {file}]) =>
            this._loadAndIndex(name, `${basePath}${file}`)
        ));
    }

    async _loadAndIndex(name, csvPath) {
        try {
            // Frozen, because get() hands the same rows to every caller.
            const data = Object.freeze((await fetchCSV(csvPath)).map(Object.freeze));

            this.specifications.set(name, data);
            this._buildIndex(name, data);
        } catch (error) {
            console.error(`Error loading ${name}:`, error);
            this.specifications.set(name, []);
        }
        // What was asked before the rows arrived ("not found") must not stay as the answer.
        this.cache.clear();
    }

    _buildIndex(name, data) {
        const {key} = SpecificationManager.SPECS[name];
        const index = new Map();
        data.forEach(item => index.set(item[key], item));
        this.indexes.set(name, index);
    }

    get(specType, key, query) {
        const cacheKey = query
            ? `${specType}:${Object.keys(query).sort().map(k => `${k}=${query[k]}`).join('&')}`
            : `${specType}:${key}`;
        if (this.cache.has(cacheKey)) return this.cache.get(cacheKey);

        let result;
        const data = this.specifications.get(specType) || [];

        if (query) {
            result = Object.freeze(data.filter(item =>
                Object.entries(query).every(([k, v]) => item[k] === v)
            ));
        } else {
            const index = this.indexes.get(specType);
            // Without an index the spec failed to load and `data` is empty, so this is null either way.
            result = (index ? index.get(key) : data.find(item =>
                item[SpecificationManager.SPECS[specType].key] === key
            )) ?? null;
        }

        this.cache.set(cacheKey, result);
        return result;
    }

    getBindingStyle(styleName) { return this.get('bindingStyles', styleName); }
    getFoldCompatibility(format) { return this.get('foldCompatibility', null, {source_format: format}); }
    getPixelDensityGuide(type, useCase) { return this.get('pixelDensity', null, {device_type: type, use_case: useCase}); }
    getVideoResolution(name) { return this.get('videoResolutions', name); }
    getColorSpace(name) { return this.get('colorSpaces', name); }
    getMinimumFontSize(format, type, content) { return this.get('fontSizes', null, {format, device_type: type, content_type: content}); }
    getWCAGContrast(elementType, level = 'AA') {
        const element = this.get('wcagContrast', elementType);
        return element ? {element: elementType, level, ratio: element[`wcag_level_${level.toLowerCase()}`], fontSize: element.font_size_pt} : null;
    }
    getFormatEquivalent(source, target) { return this.get('formatEquivalence', null, {source_format: source, target_format: target}); }
    getRegionalFormats(region) { return this.get('regionalCompatibility', region); }
    getStandardReference(format) { return this.get('standardsReference', format); }
    getVideoResolutionsByCategory(category) { return this.get('videoResolutions', null, {category}); }
    getColorSpacesByUse(useCase) { return this.get('colorSpaces', null, {best_for: useCase}); }
    getPaperType(typeName) { return this.get('paperTypes', typeName); }
    getPaperTypesByCategory(category) { return this.get('paperTypes', null, {category}); }
    getAllPaperTypes() { return this.specifications.get('paperTypes') || []; }
    getPaperTypeTranslations(typeName) { return this.get('paperTypeTranslations', typeName); }
}

// Usage:
// const specs = new SpecificationManager();
// await specs.loadAllSpecifications('./');
// const binding = specs.getBindingStyle('Perfect Binding');
// const folds = specs.getFoldCompatibility('A4');
// const font = specs.getMinimumFontSize('A4', 'Print', 'Body Text');
// const wcag = specs.getWCAGContrast('Normal Text', 'AAA');
