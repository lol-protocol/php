// verify: the repeatable part of checking "(unconfirmed)" values against the text of their sources. (the test lives in leyes-comunes/tests/).
import { parse } from "csv-parse/sync";
import * as real from "../scripts/lib/dataset.js";
import { sandbox, MARK, csv } from "./helpers/verify-env.js";
import { defineVerify } from "../../leyes-comunes/tests/verify.js";

defineVerify({ parse, real, sandbox, MARK, csv });
