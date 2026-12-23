// verify: the repeatable part of checking "(unconfirmed)" values against the text of their sources. (the test lives in leyes-comunes/tests/).
import * as real from "../scripts/lib/dataset.js";
import { sandbox, MARK, csv } from "./helpers/verify-env.js";
import { defineVerify } from "../../leyes-comunes/tests/verify.js";

defineVerify({ real, sandbox, MARK, csv });
