// Lo que comparten los e2e de comparación que miran el panel: badges, tarjetas y tooltips.
const { assert } = require("./ayudante-e2e.cjs");

/** Texto y color de un badge de comparación, según lo que dice el manual: ±10% es "en el promedio". */
async function verificarBadge(badge, delta, etiquetaBuena, etiquetaMala, etiqueta) {
  const clase = await badge.getAttribute("class");
  const texto = (await badge.textContent()).trim();
  let esperadaClase;
  let esperadoTexto;
  if (delta === null) {
    esperadaClase = "badge--neutral";
    esperadoTexto = "Sin datos de comparación";
  } else {
    // Lo que el manual llama "±10%" se mide sobre el porcentaje entero que se ve (2.5 -> 3, -0.3 -> 0).
    const entero = Number(delta.toFixed(0));
    const pct = `${entero > 0 ? "+" : ""}${entero}%`;
    if (Math.abs(entero) <= 10) {
      esperadaClase = "badge--neutral";
      esperadoTexto = `≈ promedio (${pct})`;
    } else if (entero < 0) {
      esperadaClase = "badge--good";
      esperadoTexto = `${pct} ${etiquetaBuena}`;
    } else {
      esperadaClase = "badge--bad";
      esperadoTexto = `${pct} ${etiquetaMala}`;
    }
  }
  assert.ok(clase.split(" ").includes(esperadaClase), `${etiqueta}: delta ${delta}, clase "${clase}" (esperaba ${esperadaClase})`);
  assert.equal(
    clase.split(" ").filter((c) => c.startsWith("badge--")).length,
    1,
    `${etiqueta}: un badge no puede tener dos colores ("${clase}")`
  );
  assert.equal(texto, esperadoTexto, `${etiqueta}: delta ${delta}`);
}

/** La respuesta de /api/timeline que el panel pide para ese usuario (y ese filtro de tipo). */
function esperarTimeline(page, usuario, fragmento) {
  return page.waitForResponse(
    (r) => r.url().includes("/api/timeline") && r.url().includes(`user_id=${usuario}`) && r.url().includes(fragmento) && r.status() === 200
  );
}

/** Compara cada tarjeta del panel con la respuesta de /api/timeline que la dibujó. */
async function verificarTarjetas(page, datos) {
  await page.waitForFunction((n) => document.querySelectorAll(".timeline-item").length === n, datos.timeline.length);
  const tarjetas = page.locator(".timeline-item");
  const vistos = { tarjetas: datos.timeline.length, fueraDelPromedio: 0, conMonto: 0 };
  for (let i = 0; i < datos.timeline.length; i++) {
    const item = datos.timeline[i];
    const badges = tarjetas.nth(i).locator(".badges .badge");
    assert.equal(await badges.count(), item.amount_usd === null ? 1 : 2, `${item.id}: cantidad de badges`);

    await verificarBadge(badges.nth(0), item.duration_delta_pct, "más rápido", "más lento", `${item.id} duración`);
    await verificarTooltip(badges.nth(0), item.cohort.median_duration_ms, `${item.id} duración`);
    if (item.duration_delta_pct !== null && Math.abs(item.duration_delta_pct) > 10) vistos.fueraDelPromedio++;

    if (item.amount_usd !== null) {
      vistos.conMonto++;
      await verificarBadge(badges.nth(1), item.amount_delta_pct, "más barato", "más caro", `${item.id} monto`);
      await verificarTooltip(badges.nth(1), item.cohort.median_amount_usd, `${item.id} monto`);
    }
  }
  return vistos;
}

/** Al pasar el mouse, el badge muestra mediana y p90 del universo (si el universo las tiene). */
async function verificarTooltip(badge, mediana, etiqueta) {
  const titulo = await badge.getAttribute("title");
  if (mediana === null) {
    assert.equal(titulo, null, `${etiqueta}: sin mediana no hay tooltip`);
    return;
  }
  assert.match(titulo, /^mediana: .+ · p90: .+$/, `${etiqueta}: tooltip`);
  assert.equal(titulo.includes("NaN"), false, `${etiqueta}: el tooltip no puede traer NaN ("${titulo}")`);
}

module.exports = { verificarBadge, esperarTimeline, verificarTarjetas, verificarTooltip };
