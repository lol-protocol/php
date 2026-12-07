// The source files: each URL once in source_urls.csv (id = hash of the URL), field_sources.csv pointing at it. (the test lives in leyes-comunes/tests/).
import * as real from "../scripts/lib/dataset.js";
import { sandbox } from "./helpers/sources-env.js";
import { defineSources } from "../../leyes-comunes/tests/sources.js";

defineSources({ real, sandbox });
