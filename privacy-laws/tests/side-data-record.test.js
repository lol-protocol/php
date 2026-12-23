// The test lives in leyes-comunes/tests/side-data-record.js; this file passes what is the module's own.
import { CHANGE_COLUMNS, COLUMNS, diffRecords, loadSide, writeCsv, writeSources } from "../scripts/lib/dataset.js";
import { recordChanges, unrecorded, writeRecorded } from "../scripts/record-changes.js";
import { env } from "./helpers/data-env.js";
import { P } from "./helpers/profile.js";
import { defineSideDataRecord } from "../../leyes-comunes/tests/side-data-record.js";

const { base, changes, check, sources } = env;

defineSideDataRecord({ CHANGE_COLUMNS, COLUMNS, diffRecords, loadSide, writeCsv, writeSources, recordChanges, unrecorded, writeRecorded, base, changes, check, sources, P });
