// What every group of tests reads: the project's importer wrapper, the shared core and the schema.
import { readFileSync } from "node:fs";
import { join } from "node:path";
import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";

export const PADRE = ["country_code", "country_name", "region"];
export const hayPhp = spawnSync("php", ["-v"]).status === 0;

export function readContext({ root, columns }) {
  const wrapper = readFileSync(join(root, "import_database.php"), "utf-8");
  const core = readFileSync(join(root, "..", "leyes-comunes", "importador-core.php"), "utf-8");
  const schema = readFileSync(join(root, "database_schema.sql"), "utf-8");

  const lista = (clave) => {
    const m = wrapper.match(new RegExp(`'${clave}' => \\[([\\s\\S]*?)\\]`));
    assert.ok(m, `no encuentro '${clave}' en import_database.php`);
    return [...m[1].matchAll(/'(\w+)'/g)].map((x) => x[1]);
  };
  const tabla = wrapper.match(/'ley' => '(\w+)'/)[1];
  const tablaSql = schema.match(new RegExp(`CREATE TABLE ${tabla} \\(([\\s\\S]*?)\\n\\) ENGINE`))[1];
  return { root, columns, wrapper, core, schema, lista, tabla, tablaSql };
}
