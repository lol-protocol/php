// Comparing entries of the change history: renames, repeated rows, differences nobody recorded.
/** Moves history and sources of renamed laws to the new name. */
export function followRenames(entries, side, nameField = "law_name") {
  const renames = entries.filter((e) => e.field === "law_name");
  for (const rename of renames) {
    for (const row of side) {
      if (row.country_code === rename.country_code && row[nameField] === rename.old_value) row[nameField] = rename.new_value;
    }
  }
  return side;
}

/** Todas las columnas iguales: la misma fila ya esta en changes.csv, asi que volver a anotarla no agrega nada. */
export const sameRow = (a, b) =>
  a.date === b.date && a.country_code === b.country_code && a.law_name === b.law_name && a.field === b.field && a.old_value === b.old_value && a.new_value === b.new_value;

const sameChange = (entry, recorded) =>
  recorded.country_code === entry.country_code &&
  recorded.law_name === entry.law_name &&
  recorded.field === entry.field &&
  recorded.new_value === entry.new_value;

/** Differences between the revision and the CSV that no entry of changes.csv describes. */
export function unrecorded(entries, recorded) {
  return entries.filter((entry) => !recorded.some((r) => sameChange(entry, r)));
}
