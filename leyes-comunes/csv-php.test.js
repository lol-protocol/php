// csvReadFile / csvReadRows / stripUtf8Bom (leyes-comunes/php/csv.php): the CSV reading the importer, the database check and the text cache share.
import { test } from "node:test";
import assert from "node:assert/strict";
import { execFileSync } from "node:child_process";
import { mkdtempSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";

const csv = new URL("./php/csv.php", import.meta.url).pathname;
const run = (code) => JSON.parse(execFileSync("php", ["-r", `require ${JSON.stringify(csv)}; echo json_encode(${code});`], { encoding: "utf8" }));

test("csvReadFile quita el BOM, salta líneas vacías y rellena filas cortas", () => {
  const dir = mkdtempSync(join(tmpdir(), "laws-csv-"));
  const file = join(dir, "a.csv");
  writeFileSync(file, '\uFEFFa,b\n1,"x, y"\n\n2\n');
  assert.deepEqual(run(`csvReadFile(${JSON.stringify(file)})`), { header: ["a", "b"], rows: [{ a: "1", b: "x, y" }, { a: "2", b: "" }] });
});

test("un archivo que falta o está vacío no tiene filas", () => {
  const dir = mkdtempSync(join(tmpdir(), "laws-csv-"));
  writeFileSync(join(dir, "vacio.csv"), "");
  assert.deepEqual(run(`csvReadRows(${JSON.stringify(join(dir, "nada.csv"))})`), []);
  assert.deepEqual(run(`csvReadFile(${JSON.stringify(join(dir, "vacio.csv"))})`), { header: [], rows: [] });
});

test("csvReadSourceUrls da cada URL por su id, y nada si falta el archivo", () => {
  const dir = mkdtempSync(join(tmpdir(), "laws-csv-"));
  assert.deepEqual(run(`csvReadSourceUrls(${JSON.stringify(dir)})`), []);
  writeFileSync(join(dir, "source_urls.csv"), 'source_id,url\nab12,"https://e.org/a,b"\n0123456789,https://e.org/c\n');
  assert.deepEqual(run(`csvReadSourceUrls(${JSON.stringify(dir)})`), { ab12: "https://e.org/a,b", "0123456789": "https://e.org/c" });
});

test("stripUtf8Bom solo quita el del principio", () => {
  assert.equal(run(`stripUtf8Bom("\\xEF\\xBB\\xBFhola")`), "hola");
  assert.equal(run(`stripUtf8Bom("hola")`), "hola");
});
