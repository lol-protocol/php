import { after, test } from "node:test";
import assert from "node:assert/strict";

/** ctx: what is each module's own (checkUrl, classify, mapLimit). */
export function defineCheckLinksClassify({ checkUrl, classify, mapLimit }) {
  test("status codes are classified: bot walls and server errors warn, dead pages fail", () => {
    assert.equal(classify(200, null, "u").status, "ok");
    assert.equal(classify(301, null, "u").status, "ok");
    for (const code of [401, 403, 429]) assert.equal(classify(code, null, "u").status, "warning", String(code));
    for (const code of [500, 502, 503]) assert.equal(classify(code, null, "u").status, "warning", String(code));
    for (const code of [400, 404, 410]) assert.equal(classify(code, null, "u").status, "broken", String(code));
    assert.equal(classify(null, "getaddrinfo ENOTFOUND", "u").status, "broken");
    assert.equal(classify(null, "fetch failed (CERT_HAS_EXPIRED)", "u").status, "broken");
    for (const soft of ["timeout after 15 s", "fetch failed (UND_ERR_CONNECT_TIMEOUT)", "fetch failed (UNABLE_TO_VERIFY_LEAF_SIGNATURE)", "fetch failed (ECONNRESET)", "fetch failed (EAI_AGAIN)", "fetch failed (redirect count exceeded)", "fetch failed (ERR_SSL_SSL/TLS_ALERT_HANDSHAKE_FAILURE)"]) {
      assert.equal(classify(null, soft, "u").status, "warning", soft);
    }
  });

  test("a refused connection only warns at the hosts known to turn GitHub's runners away", () => {
    const refused = "fetch failed (ECONNREFUSED)";
    assert.equal(classify(null, refused, "https://law.moj.gov.tw/Eng/LawAll.aspx").status, "warning");
    assert.equal(classify(null, refused, "https://www.ilga.gov/legislation").status, "warning"); // its subdomains too
    assert.equal(classify(null, refused, "https://example.org/x").status, "broken");
    assert.equal(classify(null, refused, "https://notilga.gov/x").status, "broken"); // another host that ends the same way
    assert.equal(classify(null, "getaddrinfo ENOTFOUND law.moj.gov.tw", "https://law.moj.gov.tw/x").status, "broken"); // gone is still broken
  });

  test("a 5xx is retried once: a server that recovers is ok, one that keeps failing only warns", async (t) => {
    const answer = (statuses) => {
      const calls = [];
      t.mock.method(globalThis, "fetch", async (url, init) => {
        calls.push(init.method);
        return new Response(null, { status: statuses[Math.min(calls.length, statuses.length) - 1] });
      });
      return calls;
    };
    let calls = answer([503, 503, 200]); // HEAD, GET, retry
    assert.equal((await checkUrl("https://example.org/x", { retryDelayMs: 0 })).status, "ok");
    assert.deepEqual(calls, ["HEAD", "GET", "GET"]);
    t.mock.restoreAll();
    calls = answer([503]);
    const result = await checkUrl("https://example.org/x", { retryDelayMs: 0 });
    assert.equal(result.status, "warning");
    assert.equal(result.code, 503);
    assert.equal(calls.length, 3);
    t.mock.restoreAll();
    calls = answer([404]); // a 4xx is not retried
    assert.equal((await checkUrl("https://example.org/x", { retryDelayMs: 0 })).status, "broken");
    assert.equal(calls.length, 2);
  });

  test("mapLimit keeps the order and never runs more than the limit at once", async () => {
    let running = 0;
    let peak = 0;
    const out = await mapLimit([30, 10, 20, 5, 1], 2, async (ms, i) => {
      running++;
      peak = Math.max(peak, running);
      await new Promise((r) => setTimeout(r, ms));
      running--;
      return i;
    });
    assert.deepEqual(out, [0, 1, 2, 3, 4]);
    assert.equal(peak, 2);
  });
}
