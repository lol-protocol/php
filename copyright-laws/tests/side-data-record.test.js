// The test lives in leyes-comunes/tests/side-data-record.js; this file passes what is the module's own.
import { CHANGE_COLUMNS, COLUMNS, diffRecords, loadSide, writeCsv, writeSources } from "../scripts/lib/dataset.js";
import { recordChanges, unrecorded, writeRecorded } from "../scripts/record-changes.js";
import { base, changes, check, sources } from "./helpers/side-data-env.js";
import { P } from "./helpers/profile.js";
import { defineSideDataRecord } from "../../leyes-comunes/tests/side-data-record.js";

defineSideDataRecord({ CHANGE_COLUMNS, COLUMNS, diffRecords, loadSide, writeCsv, writeSources, recordChanges, unrecorded, writeRecorded, base, changes, check, sources, P });
