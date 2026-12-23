// The tests live in leyes-comunes/tests/e2e-records.js; this file passes what is the module's own.
import { after } from "node:test";
import { defineRecords } from "../../../leyes-comunes/tests/e2e-records.js";
import { app, url } from "./env.js";

after(() => app.close());

defineRecords({
  app,
  url,
  twoChips: "region=europe&year=2018-",
  columns: { hidden: "Enacted", kept: "In force" },
  complete: "cl",
  compare: ["Chile", "Brazil"],
  exportRegion: "americas",
  exportedSource: /penalties_range: https?:\/\//,
});
