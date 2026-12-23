// Row checks: whitespace, required fields, country code and region, one name and region per unit, no duplicates.
// The columns, regions and required fields are the module's own and are passed in.
export function createCheckIdentity({ columns: COLUMNS, regions: REGIONS, requiredFields: REQUIRED_FIELDS }) {
  return function checkIdentity(record, fail, warn, { countries, seen }) {
    for (const field of COLUMNS) {
      const value = record[field];
      if (value !== value.trim()) {
        fail(`${field} has leading/trailing whitespace: ${JSON.stringify(value)}`);
      }
    }
    for (const field of REQUIRED_FIELDS) {
      if (!record[field]) fail(`missing required field ${field}`);
    }

    if (!/^[A-Z]{2}$/.test(record.country_code)) {
      fail(`country_code must be 2 uppercase letters, got ${JSON.stringify(record.country_code)}`);
    }
    if (!REGIONS.includes(record.region)) {
      fail(`region must be one of ${REGIONS.join("|")}, got ${JSON.stringify(record.region)}`);
    }

    const known = countries.get(record.country_code);
    if (!known) {
      countries.set(record.country_code, { name: record.country_name, region: record.region });
    } else {
      if (known.name !== record.country_name) {
        fail(`${record.country_code} has two names: ${known.name} / ${record.country_name}`);
      }
      if (known.region !== record.region) {
        fail(`${record.country_code} has two regions: ${known.region} / ${record.region}`);
      }
    }

    const key = `${record.country_code}|${record.law_name}`;
    if (seen.has(key)) fail(`duplicate ${record.country_code} + law_name "${record.law_name}"`);
    seen.add(key);
  };
}
