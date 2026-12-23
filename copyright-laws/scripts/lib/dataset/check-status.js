// Row checks on how reliable a row says it is (the rules are shared; see leyes-comunes/js/dataset/check-reliability.js),
// and on the source it must carry.
import { checkReferenceUrl, createCheckStatus } from "../../../../leyes-comunes/js/dataset.js";
import { COLUMNS } from "./constants.js";

export const checkStatus = createCheckStatus({ columns: COLUMNS });

export function checkLinkedResources(record, fail) {
  if (!record.linked_resources) fail("linked_resources is required: every row needs the source it comes from");
  else checkReferenceUrl(record, "linked_resources", fail);
}
