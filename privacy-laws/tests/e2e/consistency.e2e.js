// The test lives in leyes-comunes/tests/e2e-consistency.js; this file passes what is the module's own.
import { hydrate } from "../../app/lib/data.js";
import { CONFIG, enrichRow } from "../../app/lib/domain.js";
import * as filters from "../../app/lib/filters.js";
import { defineConsistency } from "../../../leyes-comunes/tests/e2e-consistency.js";
import { P } from "../helpers/profile.js";
import { axeViolations, openApp, root } from "./browser.js";

defineConsistency({
  app: await openApp(),
  root,
  axeViolations,
  engine: { ...filters, CONFIG, enrichRow, hydrate },
  bundleKey: P.bundleKey,
  cardWithNotes: "us",
  queries: [
    "region=americas&year=2018-2024",
    "q=data&region=americas&year=2018-2024&in=name",
    "language=Spanish&region=europe",
    "q=%22data+subject%22",
    "year=-1999",
    "framework=CoE-108&region=americas",
    "country=us",
    "q=us",
  ],
});
