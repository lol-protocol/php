// Tests of the importer's columns against the schema and the CSV (no database needed).
import { test } from "node:test";
import assert from "node:assert/strict";
import { PADRE } from "./context.js";

export function defineSchemaTests({ columns, lista, tabla, tablaSql }, { loadMaster, masterCsv }) {
  test("el importador inserta todas las columnas del CSV, y todas existen en el esquema", () => {
    const insertadas = lista("columnas");
    const delCsv = columns.filter((c) => !PADRE.includes(c));
    assert.deepEqual([...insertadas].sort(), [...delCsv].sort());
    for (const columna of insertadas) {
      assert.match(tablaSql, new RegExp(`\\n\\s+${columna}\\s`), `${columna} falta en ${tabla} de database_schema.sql`);
    }
    for (const obligatoria of lista("obligatorias")) {
      assert.ok(columns.includes(obligatoria), `${obligatoria} es obligatoria pero no es una columna del CSV`);
    }
    for (const fecha of lista("fechas")) assert.ok(insertadas.includes(fecha), `${fecha} no se inserta`);
  });

  test("cada VARCHAR de la tabla de leyes aguanta el valor más largo del CSV", () => {
    const { records } = loadMaster(masterCsv);
    const largos = [];
    for (const [, columna, ancho] of tablaSql.matchAll(/^\s+(\w+)\s+VARCHAR\((\d+)\)/gm)) {
      for (const r of records) {
        const largo = [...(r[columna] ?? "")].length;
        if (largo > Number(ancho)) largos.push(`${r.country_code} ${columna}: ${largo} > VARCHAR(${ancho})`);
      }
    }
    assert.deepEqual(largos, [], "ensancha la columna en database_schema.sql (TEXT para texto libre)");
  });
}
