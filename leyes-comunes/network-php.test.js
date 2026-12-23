// Where a redirect leads (php/cache-texts/network.php), without a server.
import { test } from "node:test";
import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import { hasPhp } from "./tests/helpers/php-server.js";

const file = join(dirname(fileURLToPath(import.meta.url)), "php", "cache-texts", "network.php");

test("resolveRedirect follows every form of Location", { skip: hasPhp ? false : "php is not installed" }, () => {
  const base = "https://a.example:8443/dir/page?x=1";
  const cases = {
    "https://b.example/z": "https://b.example/z",
    "//b.example/z": "https://b.example/z",
    "/z": "https://a.example:8443/z",
    "z": "https://a.example:8443/dir/z",
    "?x=2": "https://a.example:8443/dir/page?x=2",
  };
  for (const [location, expected] of Object.entries(cases)) {
    const out = spawnSync("php", ["-r", `require ${JSON.stringify(file)}; echo resolveRedirect($argv[1], $argv[2]);`, "--", base, location], { encoding: "utf-8" });
    assert.equal(out.stdout, expected, location);
  }
});
