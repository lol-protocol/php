// Segundo eslabón de la comparación: /api/timeline calcula el delta % de cada acción contra el promedio del universo (sin el propio usuario). Ver comparacion-java.e2e.cjs.
const { assert, paso, resumenPasos } = require("./ayudante-e2e.cjs");
const { oraculo, cercano, sesionApi, mismoDelta, deltaEsperado, REDONDEO_MS, REDONDEO_USD, datosDePrueba } = require("./comparacion-oraculo.cjs");

(async () => {
  const { paisesGrandes, masActivos } = datosDePrueba();

  await paso("/api/timeline: cada acción se compara contra el universo elegido SIN el propio usuario, y su delta % sale de ese promedio", async () => {
    const get = await sesionApi();
    const otan = (await get("/api/groups")).presets.find((p) => p.key === "otan");
    assert.ok(otan, "el preset otan existe");
    const usuario = masActivos[0];
    const casos = [
      ["todos los países", { scope: "all", paises: null, edadMin: 18, edadMax: 65, genero: "all" }],
      [`país ${paisesGrandes[0]}`, { scope: `country:${paisesGrandes[0]}`, paises: [paisesGrandes[0]], edadMin: 20, edadMax: 60, genero: "M" }],
      ["preset otan", { scope: "preset:otan", paises: otan.countries, edadMin: 18, edadMax: 65, genero: "all" }],
    ];
    for (const [etiqueta, c] of casos) {
      const q = new URLSearchParams({ user_id: usuario, scope: c.scope, age_min: String(c.edadMin), age_max: String(c.edadMax), gender: c.genero });
      const datos = await get(`/api/timeline?${q}`);
      assert.ok(datos.timeline.length > 0, `${etiqueta}: el usuario tiene acciones`);
      const { scope, age_min, age_max, gender, type } = datos.filters;
      assert.deepEqual(
        { scope, age_min, age_max, gender, type },
        { scope: c.scope, age_min: c.edadMin, age_max: c.edadMax, gender: c.genero, type: "all" },
        `${etiqueta}: los filtros que /api/timeline dice haber aplicado`
      );
      const porTipo = new Map();
      for (const item of datos.timeline) {
        if (!porTipo.has(item.type)) {
          porTipo.set(item.type, oraculo({ tipo: item.type, paises: c.paises, edadMin: c.edadMin, edadMax: c.edadMax, genero: c.genero, excluir: usuario }));
        }
        const sql = porTipo.get(item.type);
        const etiquetaItem = `${etiqueta}, ${item.id} (${item.type})`;
        assert.ok(item.cohort, `${etiquetaItem}: la acción no trae cohorte`);
        assert.equal(item.cohort.count, sql.count, `${etiquetaItem}: tamaño del universo`);
        cercano(item.cohort.avg_duration_ms, sql.count === 0 ? 0 : sql.avgMs, REDONDEO_MS, `${etiquetaItem}: promedio de duración`);
        cercano(item.cohort.avg_amount_usd, sql.avgUsd, REDONDEO_USD, `${etiquetaItem}: promedio de monto`);
        // La mediana y el p90 viajan tal cual hasta el tooltip del badge.
        cercano(item.cohort.median_duration_ms, sql.medMs, REDONDEO_MS, `${etiquetaItem}: mediana de duración`);
        cercano(item.cohort.p90_duration_ms, sql.p90Ms, REDONDEO_MS, `${etiquetaItem}: p90 de duración`);
        cercano(item.cohort.median_amount_usd, sql.medUsd, REDONDEO_USD, `${etiquetaItem}: mediana de monto`);
        cercano(item.cohort.p90_amount_usd, sql.p90Usd, REDONDEO_USD, `${etiquetaItem}: p90 de monto`);
        mismoDelta(item.duration_delta_pct, deltaEsperado(item.duration_ms, item.cohort.avg_duration_ms), `${etiquetaItem}: delta de duración`);
        mismoDelta(item.amount_delta_pct, deltaEsperado(item.amount_usd, item.cohort.avg_amount_usd), `${etiquetaItem}: delta de monto`);
      }
    }
  });

  process.exit(resumenPasos());
})();
