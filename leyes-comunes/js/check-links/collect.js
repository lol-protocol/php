// Every URL to check, with the laws (and values) that rely on it.

export function makeCollector({ urlField, dataset }) {
  function collectUrls(records, sources = [], only = []) {
    const byUrl = new Map();
    const add = (url, label) => {
      if (!byUrl.has(url)) byUrl.set(url, []);
      if (!byUrl.get(url).includes(label)) byUrl.get(url).push(label);
    };
    const wanted = (code) => !only.length || only.includes(code.toLowerCase());
    for (const record of records) {
      if (record[urlField] && wanted(record.country_code)) add(record[urlField], `${record.country_code} ${record.law_name}`);
    }
    for (const source of sources) {
      const law = dataset.findLaw(records, source.country_code, source.law_name);
      if (source.url && law && wanted(law.country_code)) add(source.url, `${law.country_code} ${law.law_name} (source of ${source.field})`);
    }
    return byUrl;
  }

  return collectUrls;
}
