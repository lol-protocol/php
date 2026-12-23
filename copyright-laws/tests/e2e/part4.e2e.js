// The tests live in leyes-comunes/tests/e2e-records.js; this file passes what is the module's own.
import { defineRecords } from "../../../leyes-comunes/tests/e2e-records.js";
import { app, url } from "./env.js";

defineRecords({
  app,
  url,
  twoChips: "region=europe&term=life-70",
  columns: { hidden: "Author rights", kept: "Treaties" },
  complete: "ug",
  compare: ["Uganda", "Kenya"],
  exportRegion: "middle_east_africa",
  exportedSource: /: https?:\/\//,
});
