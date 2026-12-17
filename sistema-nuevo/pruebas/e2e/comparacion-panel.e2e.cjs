// Tercer eslabón de la comparación: las tarjetas del panel pintan esos porcentajes con su color y su texto. Ver comparacion-java.e2e.cjs.
const { assert, paso, conNavegador, consultarSql, resumenPasos } = require("./ayudante-e2e.cjs");
const { datosDePrueba } = require("./comparacion-oraculo.cjs");
const { esperarTimeline, verificarTarjetas } = require("./comparacion-pantalla.cjs");

(async () => {
  const { masActivos } = datosDePrueba();

  await paso("las tarjetas del panel pintan esos porcentajes con el color y el texto que corresponden", async () => {
    const conPagos = consultarSql(
      "SELECT usuario_id FROM acciones WHERE tipo_clave IN ('payment', 'refund') GROUP BY 1 ORDER BY count(*) DESC, 1 LIMIT 1"
    )[0][0];
    await conNavegador(async ({ page }) => {
      // Vista 1: todas las acciones del usuario más activo (las duraciones).
      const actual = await page.inputValue("#user-select");
      const usuario = masActivos.find((u) => u !== actual);
      const [r1] = await Promise.all([esperarTimeline(page, usuario, "type=all"), page.selectOption("#user-select", usuario)]);
      const vista1 = await verificarTarjetas(page, await r1.json());
      // Para que no pase "en vacío": hay tarjetas fuera del ±10%, o sea verdes y rojas, que comprobar.
      assert.ok(vista1.fueraDelPromedio >= 3, `tarjetas fuera del ±10%: ${vista1.fueraDelPromedio}`);

      // Vista 2: solo los pagos y reembolsos de quien más tiene (los montos, que es el segundo badge).
      const [r2] = await Promise.all([esperarTimeline(page, conPagos, "type=all"), page.selectOption("#user-select", conPagos)]);
      await r2.json();
      const [r3] = await Promise.all([esperarTimeline(page, conPagos, "type=payment"), page.selectOption("#type-select", "payment")]);
      const vista2 = await verificarTarjetas(page, await r3.json());
      assert.ok(vista2.conMonto >= 1, `tarjetas con monto: ${vista2.conMonto}`);
    });
  });

  await paso("sin el servicio de estadísticas: aviso en pantalla y badges 'Sin datos de comparación', sin tooltips con NaN", async () => {
    const conPagos = consultarSql(
      "SELECT usuario_id FROM acciones WHERE tipo_clave = 'payment' AND monto_usd IS NOT NULL GROUP BY 1 ORDER BY count(*) DESC, 1 LIMIT 1"
    )[0][0];
    await conNavegador(async ({ page }) => {
      // Lo que devuelve la API cuando el servicio de estadísticas no responde (linea-tiempo-cohortes-test.php
      // comprueba esa respuesta del lado de PHP): sin cohorte, sin deltas y stats_service_available en false.
      await page.route("**/api/timeline*", async (route) => {
        const respuesta = await route.fetch();
        const datos = await respuesta.json();
        datos.stats_service_available = false;
        datos.timeline = datos.timeline.map((it) => ({ ...it, cohort: null, duration_delta_pct: null, amount_delta_pct: null }));
        await route.fulfill({ response: respuesta, json: datos });
      });
      await Promise.all([esperarTimeline(page, conPagos, "type=all"), page.selectOption("#user-select", conPagos)]);
      const [respuesta] = await Promise.all([esperarTimeline(page, conPagos, "type=payment"), page.selectOption("#type-select", "payment")]);
      const datos = await respuesta.json();
      await page.waitForFunction((n) => document.querySelectorAll(".timeline-item").length === n, datos.timeline.length);

      assert.equal(await page.isHidden("#status-message"), false, "el aviso de servicio no disponible tiene que verse");
      assert.match(await page.textContent("#status-message"), /El servicio de estadísticas \(Java\) no respondió/);

      const badges = page.locator(".timeline-item .badge");
      const cantidad = await badges.count();
      assert.ok(cantidad >= 2, `badges en pantalla: ${cantidad}`);
      for (let i = 0; i < cantidad; i++) {
        const badge = badges.nth(i);
        assert.equal((await badge.textContent()).trim(), "Sin datos de comparación", `badge ${i}`);
        assert.ok((await badge.getAttribute("class")).split(" ").includes("badge--neutral"), `badge ${i}: color`);
        assert.equal(await badge.getAttribute("title"), null, `badge ${i}: sin estadísticas no hay tooltip (no "mediana: NaN")`);
      }
    });
  });

  process.exit(resumenPasos());
})();
