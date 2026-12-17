import * as dataset from "../scripts/lib/dataset.js";
import { checkUrl, collectUrls } from "../scripts/check-links.js";
import { defineCheckLinksCli } from "../../leyes-comunes/tests/check-links-cli.js";
import { root, skip } from "./helpers/check-links-env.js";
import { P } from "./helpers/profile.js";

defineCheckLinksCli({ root, skip, urlField: P.urlField, unit: P.unit, checkUrl, collectUrls, dataset });
