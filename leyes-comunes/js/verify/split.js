// One findings CSV may hold several laws of the same country.
/** Splits the rows of one findings CSV into one block per law: each \`law_name\` row starts a new block. */
export function splitByLaw(rows) {
  const blocks = [];
  let current = null;
  for (const row of rows) {
    if (row.field === "law_name") {
      current = [row];
      blocks.push(current);
    } else {
      if (!current) {
        current = [];
        blocks.push(current);
      }
      current.push(row);
    }
  }
  return blocks.filter((b) => b.length);
}
