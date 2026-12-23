// What counts as a public address: the same answer in js/dataset/checks.js and in php/cache-texts/network.php.
import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import test from "node:test";
import { fileURLToPath } from "node:url";
import { isPrivateHost } from "./js/dataset.js";
import { groupFacts } from "./js/apply-research.js";

const network = fileURLToPath(new URL("php/cache-texts/network.php", import.meta.url));
const skip = spawnSync("php", ["-v"], { stdio: "ignore" }).status === 0 ? false : "php is not installed";

function php(call, args) {
  const code = `require ${JSON.stringify(network)}; echo json_encode(${call});`;
  const out = spawnSync("php", ["-r", code, "--", ...args], { encoding: "utf-8" });
  assert.equal(out.status, 0, out.stderr);
  return JSON.parse(out.stdout);
}

const PRIVATE = ["10.0.0.1", "127.0.0.1", "169.254.169.254", "172.16.0.1", "192.168.1.1", "100.64.0.1", "::1", "::", "::ffff:127.0.0.1", "fe80::1", "fc00::1", "fd12:3456::1"];
const PUBLIC = ["8.8.8.8", "100.63.0.1", "100.128.0.1", "172.32.0.1", "2606:4700::1111"];

test("names that merely look like a private address are public (fcc.gov, fda.gov, 10.example.com)", () => {
  for (const host of ["fcc.gov", "fda.gov", "fdic.gov", "fe80.example.org", "10.example.com"]) assert.equal(isPrivateHost(`https://${host}/x`), false, host);
  for (const host of ["localhost", "localhost.", "db.internal", "nas.local"]) assert.equal(isPrivateHost(`https://${host}/x`), true, host);
});

test("JavaScript and PHP agree on which addresses are private", { skip }, () => {
  const all = [...PRIVATE, ...PUBLIC];
  const inPhp = php("array_map('isPrivateAddress', array_slice($argv, 1))", all);
  all.forEach((ip, i) => {
    const expected = PRIVATE.includes(ip);
    assert.equal(isPrivateHost(ip.includes(":") ? `http://[${ip}]/` : `http://${ip}/`), expected, `JS ${ip}`);
    assert.equal(inPhp[i], expected, `PHP ${ip}`);
  });
});

test("a redirect that only changes the query keeps the page", { skip }, () => {
  const to = (location) => php("resolveRedirect($argv[1], $argv[2])", ["https://e.org/a/doc.php?p=1", location]);
  assert.equal(to("?p=2"), "https://e.org/a/doc.php?p=2");
  assert.equal(to("other.php"), "https://e.org/a/other.php");
  assert.equal(to("/root"), "https://e.org/root");
  assert.equal(to("//h.org/x"), "https://h.org/x");
});

test("a misspelt --min is refused instead of letting every fact through", () => {
  const rows = [{ code: "US", field: "scope", value: "x", conf: "low", source: "" }];
  assert.throws(() => groupFacts(rows, { min: "hihg" }), /min must be one of/);
  assert.equal(groupFacts(rows, { min: "high" }).get("US").facts.size, 0);
});
