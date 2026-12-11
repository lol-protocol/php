// FormatStatistics: counts and extremes by category and country.

class FormatStatistics {
    constructor(formats) {
        this.formats = formats;
        this.cache = null;
    }

    getStats() {
        if (this.cache) return this.cache;

        const countries = new Set();
        const categories = new Set();
        const types = new Set();
        const count = this.formats.length;
        let sumWidth = 0, sumHeight = 0;
        let largestFormat = null, smallestFormat = null;
        let maxArea = 0, minArea = Infinity;

        this.formats.forEach(f => {
            countries.add(f.country);
            categories.add(f.category);
            types.add(formatType(f));

            const w = parseFloat(f.width_mm) || 0;
            const h = parseFloat(f.height_mm) || 0;
            sumWidth += w;
            sumHeight += h;

            const area = w * h;
            if (area > maxArea) { maxArea = area; largestFormat = f; }
            if (area < minArea) { minArea = area; smallestFormat = f; }
        });

        this.cache = {
            totalFormats: this.formats.length,
            totalCountries: countries.size,
            totalCategories: categories.size,
            totalTypes: types.size,
            averageWidth: fixed(count ? sumWidth / count : 0),
            averageHeight: fixed(count ? sumHeight / count : 0),
            largestFormat,
            smallestFormat
        };

        return this.cache;
    }

    getFormatsByCategory() {
        return Object.fromEntries(groupBy(this.formats, f => f.category));
    }

    getFormatsByCountry() {
        return Object.fromEntries(groupBy(this.formats, f => f.country));
    }
}

// Usage:
// const stats = new FormatStatistics(formats);
// console.log(stats.getStats());
// console.log(stats.getFormatsByCategory());
