// Comparing entries of the change history: renames, repeated rows, differences nobody recorded.
import { CHANGE_COLUMNS } from "../dataset.js";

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

const sameIn = (columns) => (a, b) => columns.every((column) => a[column] === b[column]);

/** Todas las columnas iguales: la misma fila ya esta en changes.csv, asi que volver a anotarla no agrega nada. */
export const sameRow = sameIn(CHANGE_COLUMNS);

const sameChange = sameIn(["country_code", "law_name", "field", "new_value"]);

/** Differences between the revision and the CSV that no entry of changes.csv describes. */
export function unrecorded(entries, recorded) {
  return entries.filter((entry) => !recorded.some((r) => sameChange(entry, r)));
}
