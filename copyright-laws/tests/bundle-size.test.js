// The test lives in leyes-comunes/tests/bundle-size.js; this file passes what is the module's own.
import { DATA_DIR } from "../scripts/lib/dataset.js";
import { P } from "./helpers/profile.js";
import { defineBundleSize } from "../../leyes-comunes/tests/bundle-size.js";

defineBundleSize({ DATA_DIR, P });
