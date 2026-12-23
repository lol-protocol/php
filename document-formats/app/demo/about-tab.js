// The About tab: when the data changed and how much there is. Uses demo/language.js.

const showUpdated = (lastModified) => {
    const updated = document.getElementById('about-updated');
    updated.textContent = lastModified
        ? lastModified.toLocaleDateString(i18n.getLanguage(), {year: 'numeric', month: 'long', day: 'numeric'})
        : tr('demo.updatedUnknown');
    markLang(updated, !lastModified && isFallback('demo.updatedUnknown'));
};

// The two lines of the About tab that carry a number: {count} sits where the language wants it.
// Both are undefined until the catalogs load, and show "…".
const showAboutCounts = (totalFormats, totalCountries) => {
    const counts = {aboutFormats: totalFormats, aboutCountries: totalCountries};
    for (const [key, value] of Object.entries(counts)) {
        const item = document.getElementById(key === 'aboutFormats' ? 'about-formats' : 'about-countries');
        item.innerHTML = formatMessage(escapeHtml(i18n.translateCount(`demo.${key}`, value ?? 0)),
            {count: `<strong>${value === undefined ? '…' : escapeHtml(num(value))}</strong>`});
        markLang(item, isFallback(`demo.${key}`));
    }
};
