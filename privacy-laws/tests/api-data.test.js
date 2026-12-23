import { test } from "node:test";
import assert from "node:assert/strict";
import { env } from "./helpers/api-env.js";

const { get, skip } = env;

test("countries are listed from index.json with the dataset version", { skip }, async () => {
  const response = await get(env.real, "action=countries");
  assert.equal(response.status, 200);
  assert.match(response.headers.get("content-type"), /^application\/json/);
  const { data, meta } = await response.json();
  assert.ok(data.length >= 50);
  assert.deepEqual(Object.keys(data[0]), ["code", "name", "tld", "region", "lawCount"]);
  assert.match(meta.version, /^[0-9a-f]{12}$/);
});

test("per-country data is served as {data: …} with the requested format", { skip }, async () => {
  const laws = await (await get(env.real, "action=country&tld=us")).json();
  assert.ok(laws.data.length >= 2 && laws.data.every((law) => law.country_code === "US"));
  assert.equal(laws.data.find((law) => law.law_name.includes("COPPA")).penalties_range, "Up to $53,088 per violation (inflation-adjusted FTC maximum, 2025 amount, unchanged for 2026) (unconfirmed)");

  const info = await (await get(env.real, "action=country_info&tld=eu")).json();
  assert.deepEqual(info.data, { code: "EU", name: "European Union", tld: "eu", region: "europe", lawCount: 1 });

  const csv = await get(env.real, "action=country_csv&tld=eu");
  assert.match(csv.headers.get("content-type"), /^text\/csv/);
  assert.match(await csv.text(), /^country_code,country_name,region,law_name/);

  assert.equal((await get(env.real, "action=country&tld=US")).status, 200); // upper case is accepted
  assert.equal((await get(env.real, "action=bundle")).status, 200);
});

test("tld is validated: no path traversal, no other module's data", { skip }, async () => {
  for (const tld of ["../../copyright-laws/jurisdictions/gb", "us/../gb", "%00us", "us%0A", "u", "usa", "u1", "", "..", "%2e%2e"]) {
    const response = await get(env.real, `action=country&tld=${tld}`);
    assert.equal(response.status, 400, `tld=${tld}`);
    assert.match((await response.json()).error, /2-letter/);
  }
  assert.equal((await get(env.real, "action=country&tld=zz")).status, 404);
});

test("responses are cacheable: ETag/Last-Modified answer 304", { skip }, async () => {
  for (const query of ["action=countries", "action=bundle", "action=country&tld=us"]) {
    const first = await get(env.real, query);
    const etag = first.headers.get("etag");
    const modified = first.headers.get("last-modified");
    assert.match(etag, /^W\/"/);
    assert.match(first.headers.get("cache-control"), /max-age=\d+/);
    await first.arrayBuffer();

    const byEtag = await get(env.real, query, { headers: { "If-None-Match": etag } });
    assert.equal(byEtag.status, 304, `${query} If-None-Match`);
    const bySince = await get(env.real, query, { headers: { "If-Modified-Since": modified } });
    assert.equal(bySince.status, 304, `${query} If-Modified-Since`);
    const any = await get(env.real, query, { headers: { "If-None-Match": "*" } });
    assert.equal(any.status, 304, `${query} If-None-Match: *`);
    const stale = await get(env.real, query, { headers: { "If-None-Match": 'W/"stale"' } });
    assert.equal(stale.status, 200, `${query} stale etag`);
    await stale.arrayBuffer();
  }
});
