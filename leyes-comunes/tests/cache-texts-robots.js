import { test } from "node:test";
import assert from "node:assert/strict";
import { mkdtempSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { startPhpServer } from "../tests/helpers/php-server.js";

/** ctx: what is each module's own (fixtures, index, php, skip, live, P). */
export function defineCacheTextsRobots({ fixtures, index, php, skip, live, P }) {
  test("robots.txt is honoured: our group wins over *, longest rule wins, every redirect hop is checked", { skip }, async () => {
    const site = await startPhpServer(live.pageDir, { router: join(fixtures, "router.php"), env: { FIXTURE_DIR: live.pageDir, ROBOTS: "rules" } });
    const broken = await startPhpServer(live.pageDir, { router: join(fixtures, "router.php"), env: { FIXTURE_DIR: live.pageDir, ROBOTS: "500" } });
    const isolated = mkdtempSync(join(tmpdir(), "laws-robots-"));
    try {
      const law = (law_name, base, path) => ({ law_name, [P.urlField]: `${base}${path}` });
      const bundle = { [P.bundleKey]: [{ code: "XR", tld: "xr", name: "R", region: "europe", lawCount: 6, laws: [
        law("Open", site.url, "/law.html"),
        law("Secret", site.url, "/private/secret"),
        law("Public page", site.url, "/private/public-page"),
        law("Public page two", site.url, "/private/public-page-2"),
        law("Via redirect", site.url, "/to-private"),
        law("Broken robots", broken.url, "/law.html"),
      ] }] };
      writeFileSync(join(isolated, "index.json"), JSON.stringify(bundle));
      const { stdout, status } = php(["--delay=0", "--timeout=5", "--allow-private-hosts"], { env: { LAWS_DATA_DIR: isolated } });
      assert.equal(status, 0);
      assert.match(stdout, /\[ok\] xr\/open /); // "User-agent: *" says Disallow: /, but our own group applies
      assert.match(stdout, /\[skip\] xr\/secret {2}disallowed by robots\.txt/);
      assert.match(stdout, /\[fail\] xr\/public-page {2}HTTP 404/); // allowed by the longer Allow rule, so it was requested
      assert.match(stdout, /\[skip\] xr\/public-page-two {2}disallowed by robots\.txt/); // "$" anchors the Allow rule
      assert.match(stdout, /\[skip\] xr\/via-redirect {2}disallowed by robots\.txt/);
      assert.match(stdout, /\[skip\] xr\/broken-robots {2}robots\.txt answered with a server error/);
    } finally {
      await site.stop();
      await broken.stop();
      rmSync(isolated, { recursive: true, force: true });
    }
  });
}
