// Tests of what the shared importer core does: connection, side files, all-or-nothing.
import { test } from "node:test";
import assert from "node:assert/strict";

export function defineCoreTests({ core, schema }) {
  test("lee la conexión de DB_HOST, DB_PORT, DB_USER y DB_PASSWORD y usa utf8mb4", () => {
    for (const nombre of ["DB_HOST", "DB_PORT", "DB_USER", "DB_PASSWORD"]) {
      assert.match(core, new RegExp(`getenv\\('${nombre}'\\)`), `${nombre} no se lee`);
    }
    assert.match(core, /charset=utf8mb4/);
  });

  test("los archivos laterales tienen su tabla en el esquema y el importador los lee", () => {
    for (const [tabla, archivo] of [
      ["field_sources", "field_sources.csv"],
      ["law_changes", "changes.csv"],
      ["value_translations", "value_translations.csv"],
    ]) {
      assert.match(schema, new RegExp(`CREATE TABLE ${tabla} \\(`), `${tabla} no está en el esquema`);
      assert.match(core, new RegExp(`INSERT INTO ${tabla}\\b`), `${tabla} no se llena nunca`);
      assert.match(core, new RegExp(archivo.replace(".", "\\.")), `${archivo} no se lee nunca`);
    }
    assert.match(core, /DELETE FROM law_changes/);
    assert.match(core, /DELETE FROM value_translations/);
  });

  test("--import es todo o nada y se puede repetir", () => {
    for (const parte of [/beginTransaction\(\)/, /commit\(\)/, /rollBack\(\)/, /DELETE FROM \{\$c\['law'\]\}/]) {
      assert.match(core, parte);
    }
  });
}
