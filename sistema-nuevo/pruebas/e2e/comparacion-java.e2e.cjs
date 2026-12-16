// Los porcentajes y los colores de los badges de cada tarjeta ("+25% más lento", "≈ promedio (+3%)")
// salen de una cadena de tres eslabones: el servicio Java calcula promedio/mediana/p90 de un universo
// de comparación, PHP calcula el delta % de cada acción contra ese promedio y el JS lo pinta verde,
// rojo o gris. Los demás e2e solo ven que los badges existan; ninguno miraba un valor. Acá cada
// eslabón se contrasta contra PostgreSQL, que sirve de oráculo independiente: percentile_cont()
// usa la misma definición de percentil (interpolación lineal, rank = p * (n - 1)) pero es otra
// implementación, y lee las tablas en vez del CSV que lee Java.
// (Este archivo es el primer eslabón: el servicio Java contra PostgreSQL. Los otros dos: comparacion-api y comparacion-panel.)
const { assert, paso, consultarSql, resumenPasos } = require("./ayudante-e2e.cjs");
const { oraculo, javaStats, compararUniverso, datosDePrueba } = require("./comparacion-oraculo.cjs");

(async () => {
  const { tipos, paisesGrandes, masActivos } = datosDePrueba();

  await paso("servicio Java == PostgreSQL: promedio, mediana y p90 de cada tipo de acción, sin filtros", async () => {
    assert.ok(tipos.length >= 10, `tipos de acción en la base: ${tipos.length}`);
    for (const tipo of tipos) {
      compararUniverso(await javaStats({ tipo }), oraculo({ tipo }), `tipo ${tipo}`);
    }
  });

  await paso("servicio Java == PostgreSQL con filtros de país, edad y género, y sin el propio usuario", async () => {
    const variantes = [
      ["países, sin el usuario más activo", { paises: paisesGrandes, excluir: masActivos[0] }],
      ["edad y género", { edadMin: 25, edadMax: 45, genero: "M" }],
      ["todo junto", { paises: paisesGrandes, edadMin: 20, edadMax: 60, genero: "F", excluir: masActivos[0] }],
    ];
    let conAcciones = 0;
    for (const [etiqueta, filtros] of variantes) {
      for (const tipo of tipos) {
        const sql = oraculo({ tipo, ...filtros });
        compararUniverso(await javaStats({ tipo, ...filtros }), sql, `${etiqueta}, tipo ${tipo}`);
        if (sql.count > 0) conAcciones++;
      }
    }
    // Para que no pase "en vacío": la mayoría de los universos filtrados tiene acciones que comparar.
    assert.ok(conAcciones >= 20, `universos filtrados con acciones: ${conAcciones} de ${variantes.length * tipos.length}`);
  });

  await paso("servicio Java == PostgreSQL con universos de 1, 2 y 3 acciones (el percentil con pocos datos)", async () => {
    const chicos = consultarSql(`
      SELECT a.tipo_clave, u.pais_codigo, count(*)
      FROM acciones a JOIN usuarios u ON u.id = a.usuario_id
      GROUP BY 1, 2 HAVING count(*) <= 3 ORDER BY 3, 1, 2`);
    for (const n of [1, 2, 3]) {
      const delTamano = chicos.filter(([, , c]) => Number(c) === n).slice(0, 4);
      assert.ok(delTamano.length > 0, `hay universos de ${n} acciones para probar`);
      for (const [tipo, pais] of delTamano) {
        compararUniverso(await javaStats({ tipo, paises: [pais] }), oraculo({ tipo, paises: [pais] }), `${n} acción(es): ${tipo} en ${pais}`);
      }
    }
    // Y lo mismo con montos, que son opcionales: hay pagos sin monto que el promedio tiene que saltear.
    const conMonto = consultarSql(`
      SELECT a.tipo_clave, u.pais_codigo
      FROM acciones a JOIN usuarios u ON u.id = a.usuario_id
      GROUP BY 1, 2 HAVING count(a.monto_usd) BETWEEN 1 AND 3 ORDER BY 1, 2 LIMIT 6`);
    assert.ok(conMonto.length > 0, "hay universos chicos con montos para probar");
    for (const [tipo, pais] of conMonto) {
      compararUniverso(await javaStats({ tipo, paises: [pais] }), oraculo({ tipo, paises: [pais] }), `con montos: ${tipo} en ${pais}`);
    }
  });

  await paso("servicio Java == PostgreSQL en un universo sin ninguna acción: cuenta 0, sin mediana ni p90", async () => {
    for (const tipo of ["payment", "login"]) {
      const real = await javaStats({ tipo, paises: ["ZZ"] });
      assert.equal(real.count, 0, `universo vacío, ${tipo}`);
      compararUniverso(real, oraculo({ tipo, paises: ["ZZ"] }), `universo vacío, ${tipo}`);
    }
  });

  process.exit(resumenPasos());
})();
