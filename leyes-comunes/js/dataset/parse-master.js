// The reader of every CSV of the data: text -> { records, header }.

/** `parse` is csv-parse's, which each module installs (leyes-comunes/ has no packages). */
export const createParseMaster = (parse) => (text) => {
  const records = parse(text, { columns: true, skip_empty_lines: true, bom: true });
  return { records, header: records.length ? Object.keys(records[0]) : [] };
};
