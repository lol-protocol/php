// cliArgs y parseStrict (leyes-comunes/js/cli-args.js): lo que leen todos los scripts de línea de comandos.
import { test } from "node:test";
import assert from "node:assert/strict";
import { cliArgs, parseStrict, splitList } from "./js/cli-args.js";

test("cliArgs separa posicionales, opciones, listas y banderas", () => {
  const args = cliArgs(["plan", "--only=US, ca,,", "--limit=5", "--dry"]);
  assert.deepEqual(args.positional, ["plan"]);
  assert.equal(args.option("limit"), "5");
  assert.equal(args.option("nada"), undefined);
  assert.deepEqual(args.list("only"), ["us", "ca"]);
  assert.deepEqual(args.list("skip"), []);
  assert.ok(args.has("dry"));
  assert.ok(!args.has("limit"));
});

test("--dry y --dry-run son lo mismo: ninguna de las dos se ignora", () => {
  for (const flag of ["--dry", "--dry-run"]) assert.equal(cliArgs(["a", flag]).dry, true, flag);
  assert.equal(cliArgs(["a"]).dry, false);
});

test("splitList acepta undefined", () => {
  assert.deepEqual(splitList(undefined), []);
});

test("parseStrict aplica la regla que coincide y falla ante lo desconocido", () => {
  const rules = [
    ["--check", (o) => { o.check = true; }],
    [/^--since=(.+)$/, (o, m) => { o.since = m[1]; }],
  ];
  assert.deepEqual(parseStrict(["--check", "--since=abc"], { check: false, since: "HEAD" }, rules), { check: true, since: "abc" });
  assert.deepEqual(parseStrict([], { check: false }, rules), { check: false });
  assert.throws(() => parseStrict(["--nope"], {}, rules), /unknown option --nope/);
});
