// The test lives in leyes-comunes/tests/replace-url.js; this file passes what is the module's own.
import * as real from "../scripts/lib/dataset.js";
import { P } from "./helpers/profile.js";
import { defineReplaceUrl } from "../../leyes-comunes/tests/replace-url.js";

defineReplaceUrl({ real, P });
