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
  cardWithNotes: "ir",
  queries: [
    "treaty=Berne,WCT&region=europe",
    "term=life-50&region=asia_pacific",
    "q=orphan&in=rights&term=life-70",
    "treaty=TRIPS&term=life-70,life-60",
    "treaty=WPPT&region=middle_east_africa",
    "country=mx",
    "q=br",
  ],
});
