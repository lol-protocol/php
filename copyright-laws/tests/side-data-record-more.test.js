// The test lives in leyes-comunes/tests/side-data-record-more.js; this file passes what is the module's own.
import { CHANGE_COLUMNS, COLUMNS, writeCsv } from "../scripts/lib/dataset.js";
import { recordChanges, unrecorded } from "../scripts/record-changes.js";
import { env } from "./helpers/data-env.js";
import { P } from "./helpers/profile.js";
import { defineSideDataRecordMore } from "../../leyes-comunes/tests/side-data-record-more.js";

const { base, changes, check } = env;

defineSideDataRecordMore({ CHANGE_COLUMNS, COLUMNS, writeCsv, recordChanges, unrecorded, base, changes, check, P });
