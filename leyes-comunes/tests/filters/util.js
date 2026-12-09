import { test } from "node:test";
import assert from "node:assert/strict";

export function defineFiltersUtilTests({ filters, util, env }) {
  const { facetOptions } = filters;
  const { csvCell, escapeHtml, normalize, safeUrl, toCsv } = util;
  const { count, data, facet } = env;

  /* ---------- Safe rendering helpers ---------- */

  test("escapeHtml, safeUrl, normalize and CSV helpers", () => {
    assert.equal(escapeHtml(`<img src=x onerror="a()"> & 'q'`), "&lt;img src=x onerror=&quot;a()&quot;&gt; &amp; &#39;q&#39;");
    assert.equal(safeUrl("https://gdpr-info.eu/"), "https://gdpr-info.eu/");
    assert.equal(safeUrl("javascript:alert(1)"), "");
    assert.equal(safeUrl("data:text/html,<b>"), "");
    assert.equal(safeUrl("not a url"), "");
    assert.equal(normalize("Perú ÑANDÚ"), "peru nandu");

    assert.equal(csvCell('say "hi", ok'), '"say ""hi"", ok"');
    assert.equal(csvCell("=SUM(A1:A2)"), `"'=SUM(A1:A2)"`); // formula injection defused
    assert.equal(csvCell("+1"), `"'+1"`);
    assert.equal(csvCell(null), '""');
    assert.equal(toCsv(["a", "b"], [{ a: "1", b: "x,y" }]), 'a,b\n"1","x,y"\n');
  });

  test("the data-status facet lists the most trustworthy status first and filters by it", () => {
    const values = facetOptions(data.rows, facet("source")).map((o) => o.value);
    assert.deepEqual(values, ["verified", "researched", "curated"].filter((v) => values.includes(v)));
    assert.equal(count("source=researched"), data.rows.filter((r) => r.data_status === "researched").length);
    assert.equal(count("source=researched,curated"), data.rows.length - data.rows.filter((r) => r.data_status === "verified").length);
  });
}
