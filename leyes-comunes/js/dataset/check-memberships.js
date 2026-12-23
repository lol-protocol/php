// Row checks on a pair of list columns (treaties, frameworks) with three states per value: in `yesField` (takes part),
// in `noField` (confirmed that it does not), or in neither (not confirmed).

const splitCell = (cell) => (cell ? cell.split("/") : []);

/**
 * @param {object} cfg
 * @param {string} cfg.noun      what one value is called in the messages ("treaty", "framework")
 * @param {string[]} cfg.known   the allowed values
 * @param {string} cfg.yesField  column of the values it takes part in
 * @param {string} cfg.noField   column of the values it is confirmed not to take part in
 */
export function createCheckMemberships({ noun, known, yesField, noField }) {
  return function checkMemberships(record, fail) {
    for (const field of [yesField, noField]) {
      const listed = splitCell(record[field]);
      for (const value of listed) {
        if (!known.includes(value)) fail(`unknown ${noun} ${JSON.stringify(value)} in ${field} (allowed: ${known.join(", ")})`);
      }
      if (new Set(listed).size !== listed.length) fail(`${field} lists the same ${noun} twice: ${record[field]}`);
    }
    const both = splitCell(record[noField]).filter((value) => splitCell(record[yesField]).includes(value));
    if (both.length) fail(`${both.join(", ")} is listed both in ${yesField} and in ${noField}`);
  };
}
