// recordChanges() and main() bound to one project's dataset.
import { makeMain } from "./cli.js";
import { makeRecorder } from "./record.js";

export function createRecordChanges({ dataset }) {
  const { recordChanges, writeRecorded } = makeRecorder({ dataset });
  return { recordChanges, writeRecorded, main: makeMain({ dataset, recordChanges, writeRecorded }) };
}
