// robots.txt parsing (php/cache-texts/robots-parse.php), without a server: the text goes in, the rules come out.
import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import test from "node:test";

const file = join(dirname(fileURLToPath(import.meta.url)), "php", "cache-texts", "robots-parse.php");
const hasPhp = spawnSync("php", ["-v"], { stdio: "ignore" }).status === 0;
const skip = hasPhp ? false : "php is not installed";

function robots(body, path) {
  const code = `define('USER_AGENT', 'demo-bot/1.0'); require ${JSON.stringify(file)};
    $r = parseRobots(base64_decode($argv[1]), robotsToken());
    echo json_encode(['rules' => $r['rules'], 'delay' => $r['delay'], 'allows' => robotsAllows($r['rules'], $argv[2])]);`;
  const out = spawnSync("php", ["-r", code, "--", Buffer.from(body).toString("base64"), path], { encoding: "utf-8" });
  assert.equal(out.status, 0, out.stderr);
  return JSON.parse(out.stdout);
}

test("our group wins over *, and the longest rule wins", { skip }, () => {
  const body = "User-agent: *\nDisallow: /\n\nUser-agent: demo-bot\nDisallow: /private\nAllow: /private/open\nCrawl-delay: 3\n";
  assert.equal(robots(body, "/page").allows, true);
  assert.equal(robots(body, "/private/x").allows, false);
  assert.equal(robots(body, "/private/open/x").allows, true);
  assert.equal(robots(body, "/page").delay, 3);
});

test("a byte-order mark does not hide the first group", { skip }, () => {
  assert.equal(robots("﻿User-agent: *\nDisallow: /secret\n", "/secret").allows, false);
});

test("an empty Disallow allows everything, '$' anchors and comments are ignored", { skip }, () => {
  assert.equal(robots("User-agent: *\nDisallow:\n", "/any").allows, true);
  const anchored = "User-agent: *\nDisallow: /*.pdf$ # no pdfs\n";
  assert.equal(robots(anchored, "/a/b.pdf").allows, false);
  assert.equal(robots(anchored, "/a/b.pdf?x=1").allows, true);
});

test("without a matching group everything is allowed", { skip }, () => {
  assert.equal(robots("User-agent: other\nDisallow: /\n", "/page").allows, true);
});
