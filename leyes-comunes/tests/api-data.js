// The data endpoints of the API: the list, the files of one entry, the checks of tld and the 304 answers.
import { test } from "node:test";
import assert from "node:assert/strict";

/**
 * ctx: what is each module's own (get, skip, live, P), tld (an entry to ask for), checkLaws (asserts on its laws) and
 * twinPath, a path into the other module's data that must not be reachable.
 */
export function defineApiData({ get, skip, live, P, tld, checkLaws, twinPath }) {
  test("the entries are listed from index.json with the dataset version", { skip }, async () => {
    const response = await get(live.real, `action=${P.bundleKey}`);
    assert.equal(response.status, 200);
    assert.match(response.headers.get("content-type"), /^application\/json/);
    const { data, meta } = await response.json();
    assert.ok(data.length >= 50);
    assert.deepEqual(Object.keys(data[0]), ["code", "name", "tld", "region", "lawCount"]);
    assert.match(meta.version, /^[0-9a-f]{12}$/);
  });

  test("the data of one entry is served as {data: …} with the requested format", { skip }, async () => {
    checkLaws((await (await get(live.real, `action=${P.unit}&tld=${tld}`)).json()).data);

    const info = await (await get(live.real, `action=${P.unit}_info&tld=eu`)).json();
    assert.deepEqual(info.data, { code: "EU", name: "European Union", tld: "eu", region: "europe", lawCount: 1 });

    const csv = await get(live.real, `action=${P.unit}_csv&tld=eu`);
    assert.match(csv.headers.get("content-type"), /^text\/csv/);
    assert.match(await csv.text(), /^country_code,country_name,region,law_name/);

    assert.equal((await get(live.real, `action=${P.unit}&tld=US`)).status, 200); // upper case is accepted
    assert.equal((await get(live.real, "action=bundle")).status, 200);
  });

  test("tld is validated: no path traversal, no other module's data", { skip }, async () => {
    for (const bad of [twinPath, "us/../gb", "%00us", "us%0A", "u", "usa", "u1", "", "..", "%2e%2e"]) {
      const response = await get(live.real, `action=${P.unit}&tld=${bad}`);
      assert.equal(response.status, 400, `tld=${bad}`);
      assert.match((await response.json()).error, /2-letter/);
    }
    assert.equal((await get(live.real, `action=${P.unit}&tld=zz`)).status, 404);
  });

  test("responses are cacheable: ETag/Last-Modified answer 304", { skip }, async () => {
    for (const query of [`action=${P.bundleKey}`, "action=bundle", `action=${P.unit}&tld=${tld}`]) {
      const first = await get(live.real, query);
      const etag = first.headers.get("etag");
      const modified = first.headers.get("last-modified");
      assert.match(etag, /^W\/"/);
      assert.match(first.headers.get("cache-control"), /max-age=\d+/);
      await first.arrayBuffer();

      const byEtag = await get(live.real, query, { headers: { "If-None-Match": etag } });
      assert.equal(byEtag.status, 304, `${query} If-None-Match`);
      const bySince = await get(live.real, query, { headers: { "If-Modified-Since": modified } });
      assert.equal(bySince.status, 304, `${query} If-Modified-Since`);
      const any = await get(live.real, query, { headers: { "If-None-Match": "*" } });
      assert.equal(any.status, 304, `${query} If-None-Match: *`);
      const stale = await get(live.real, query, { headers: { "If-None-Match": 'W/"stale"' } });
      assert.equal(stale.status, 200, `${query} stale etag`);
      await stale.arrayBuffer();
    }
  });
}
