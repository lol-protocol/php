import { test } from "node:test";
import assert from "node:assert/strict";
import { cpSync, mkdirSync, mkdtempSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { startPhpServer } from "./helpers/php-server.js";

/** ctx: what is each module's own (get, root, skip, live, P). */
export function defineApiHttp({ get, root, skip, live, P }) {
  test("large responses are gzip-compressed", { skip }, async () => {
    const plain = await (await get(live.real, "action=bundle", { headers: { "Accept-Encoding": "identity" } })).arrayBuffer();
    // fetch() transparently decodes gzip, so compare against a raw request instead
    const raw = await new Promise((resolve, reject) => {
      import("node:http").then(({ get: httpGet }) => {
        httpGet(`${live.real.url}/api.php?action=bundle`, { headers: { "Accept-Encoding": "gzip" } }, (res) => {
          let size = 0;
          res.on("data", (chunk) => (size += chunk.length));
          res.on("end", () => resolve({ size, encoding: res.headers["content-encoding"] }));
        }).on("error", reject);
      });
    });
    assert.equal(raw.encoding, "gzip");
    assert.ok(raw.size < plain.byteLength / 3, `gzip ${raw.size} vs plain ${plain.byteLength}`);
  });

  test("only GET, HEAD and OPTIONS are allowed; unknown actions are rejected", { skip }, async () => {
    const post = await get(live.real, `action=${P.bundleKey}`, { method: "POST" });
    assert.equal(post.status, 405);
    assert.match(post.headers.get("allow"), /GET/);
    assert.equal((await get(live.real, `action=${P.bundleKey}`, { method: "OPTIONS" })).status, 204);
    const head = await get(live.real, `action=${P.bundleKey}`, { method: "HEAD" });
    assert.equal(head.status, 200);
    assert.equal((await head.text()), "");
    assert.equal((await get(live.real, "action=nope")).status, 400);
    for (const query of ["action[]=x", `action=${P.unit}&tld[]=us`, "action=text&tld=us&slug[]=x"]) {
      const list = await get(live.real, query);
      assert.equal(list.status, 400, query);
      assert.ok((await list.json()).error, `${query}: only JSON, without PHP warnings`);
    }
    assert.equal((await fetch(`${live.real.url}/api/start.php`)).status, 404, "the API is only reached through api.php");
    assert.equal((await get(live.real, `action=${P.bundleKey}`)).headers.get("access-control-allow-origin"), "*");
  });

  test("cached reference texts: list, read as Markdown/plain text, validate the slug", { skip }, async () => {
    const list = await (await get(live.sandbox, "action=texts&tld=xa")).json();
    assert.equal(list.data[0].slug, "demo-law");
    assert.deepEqual((await (await get(live.sandbox, "action=texts&tld=xb")).json()).data, []); // known entry, nothing cached
    assert.equal((await get(live.sandbox, "action=texts&tld=zz")).status, 404);

    const md = await get(live.sandbox, "action=text&tld=xa&slug=demo-law");
    assert.match(md.headers.get("content-type"), /^text\/markdown; charset=utf-8/);
    assert.match(await md.text(), /# Demo[\s\S]*protección/);
    const txt = await get(live.sandbox, "action=text&tld=xa&slug=plain-law");
    assert.match(txt.headers.get("content-type"), /^text\/plain/);
    assert.equal(await txt.text(), "Plain text law\n");

    assert.equal((await get(live.sandbox, "action=text&tld=xa&slug=missing")).status, 404);
    for (const slug of ["../index", "demo-law.md", "Demo", "-x", ""]) {
      assert.equal((await get(live.sandbox, `action=text&tld=xa&slug=${encodeURIComponent(slug)}`)).status, 400, `slug=${slug}`);
    }
  });

  test("a 304 for the list does not read the dataset: the validators come from the file alone", { skip }, async () => {
    // index.json here is not even JSON: decoding it would fail, so only a 304 that never reads it can pass.
    const broken = mkdtempSync(join(tmpdir(), "laws-api-304-"));
    let server;
    try {
      cpSync(join(root, "api.php"), join(broken, "api.php"));
      cpSync(join(root, "api"), join(broken, "api"), { recursive: true });
      mkdirSync(join(broken, P.bundleKey, "built"), { recursive: true });
      writeFileSync(join(broken, P.bundleKey, "built", "index.json"), "not json at all\n");
      server = await startPhpServer(broken);
      const head = await get(server, `action=${P.bundleKey}`, { method: "HEAD" });
      const etag = head.headers.get("etag");
      assert.ok(etag, "HEAD already carries the ETag");
      const revalidated = await get(server, `action=${P.bundleKey}`, { headers: { "If-None-Match": etag } });
      assert.equal(revalidated.status, 304);
    } finally {
      await server?.stop();
      rmSync(broken, { recursive: true, force: true });
    }
  });
}
