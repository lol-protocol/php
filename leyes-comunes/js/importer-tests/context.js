// What every group of tests reads: the project's importer wrapper, the shared core and the schema.
import { readFileSync, readdirSync } from "node:fs";
import { join } from "node:path";
import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";

export const PADRE = ["country_code", "country_name", "region"];
export const hayPhp = spawnSync("php", ["-v"]).status === 0;

export function readContext({ root, columns }) {
  const wrapper = readFileSync(join(root, "import_database.php"), "utf-8");
  const comunes = join(root, "..", "leyes-comunes");
  // El importador es una clase repartida en rasgos (php/importer/*.php): las pruebas leen el conjunto.
  const core = [join(comunes, "php", "importer.php"), join(comunes, "php", "database.php"), ...readdirSync(join(comunes, "php", "importer")).sort().map((f) => join(comunes, "php", "importer", f))]
    .map((f) => readFileSync(f, "utf-8"))
    .join("\n");
  const schema = readFileSync(join(root, "database_schema.sql"), "utf-8");

  const lista = (clave) => {
    const m = wrapper.match(new RegExp(`'${clave}' => \\[([\\s\\S]*?)\\]`));
    assert.ok(m, `no encuentro '${clave}' en import_database.php`);
    return [...m[1].matchAll(/'(\w+)'/g)].map((x) => x[1]);
  };
  const tabla = wrapper.match(/'law' => '(\w+)'/)[1];
  const tablaSql = schema.match(new RegExp(`CREATE TABLE ${tabla} \\(([\\s\\S]*?)\\n\\) ENGINE`))[1];
  return { root, columns, wrapper, core, schema, lista, tabla, tablaSql };
}
