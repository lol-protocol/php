// Lo que comparten los e2e de comparación (comparacion-*.e2e.cjs): el oráculo en PostgreSQL, el cliente del servicio Java
// y la sesión de la API. CommonJS por lo mismo que ayudante-e2e.cjs.
const { assert, consultarSql, API_URL, JAVA_URL } = require("./ayudante-e2e.cjs");

// El servicio redondea a 1 decimal las duraciones y a 2 los montos en USD.
const REDONDEO_MS = 0.05;
const REDONDEO_USD = 0.005;

/** Los valores van a un SQL armado a mano: solo pasan los que tienen la forma esperada. */
function validar(valor, patron, que) {
  if (!patron.test(valor)) throw new Error(`${que} inesperado: ${valor}`);
  return valor;
}

/**
 * El universo que arma ManejadorEstadisticas (tipo + países + edad + género, sin el usuario
 * excluido), pero calculado con SQL sobre las tablas.
 */
function oraculo({ tipo, paises = null, edadMin = 0, edadMax = 150, genero = "all", excluir = null }) {
  const donde = [
    `a.tipo_clave = '${validar(tipo, /^[a-z_]+$/, "tipo")}'`,
    `u.edad BETWEEN ${Number(edadMin)} AND ${Number(edadMax)}`,
  ];
  if (paises !== null) {
    donde.push(`u.pais_codigo IN (${paises.map((p) => `'${validar(p, /^[A-Z]{2}$/, "país")}'`).join(", ")})`);
  }
  if (genero !== "all") donde.push(`u.genero = '${validar(genero, /^[MFO]$/, "género")}'`);
  if (excluir !== null) donde.push(`a.usuario_id <> '${validar(excluir, /^u\d+$/, "usuario")}'`);

  const [fila] = consultarSql(`
    SELECT count(*),
           avg(a.duracion_ms),
           percentile_cont(0.5) WITHIN GROUP (ORDER BY a.duracion_ms),
           percentile_cont(0.9) WITHIN GROUP (ORDER BY a.duracion_ms),
           avg(a.monto_usd),
           percentile_cont(0.5) WITHIN GROUP (ORDER BY a.monto_usd),
           percentile_cont(0.9) WITHIN GROUP (ORDER BY a.monto_usd)
    FROM acciones a JOIN usuarios u ON u.id = a.usuario_id
    WHERE ${donde.join(" AND ")}`);
  const [count, avgMs, medMs, p90Ms, avgUsd, medUsd, p90Usd] = fila.map((c) => (c === null ? null : Number(c)));
  return { count, avgMs, medMs, p90Ms, avgUsd, medUsd, p90Usd };
}

async function javaStats({ tipo, paises = null, edadMin, edadMax, genero, excluir }) {
  const q = new URLSearchParams({ type: tipo });
  if (paises !== null) q.set("countries", paises.join(","));
  if (edadMin !== undefined) q.set("age_min", String(edadMin));
  if (edadMax !== undefined) q.set("age_max", String(edadMax));
  if (genero !== undefined) q.set("gender", genero);
  if (excluir !== undefined && excluir !== null) q.set("exclude", excluir);
  const r = await fetch(`${JAVA_URL}/stats?${q}`);
  assert.equal(r.status, 200, `GET /stats?${q}`);
  return r.json();
}

function cercano(real, esperado, tolerancia, etiqueta) {
  if (esperado === null) {
    assert.equal(real, null, `${etiqueta}: esperaba null y vino ${real}`);
    return;
  }
  assert.notEqual(real, null, `${etiqueta}: esperaba ${esperado} y vino null`);
  assert.ok(Math.abs(real - esperado) <= tolerancia + 1e-9, `${etiqueta}: servicio ${real} vs PostgreSQL ${esperado}`);
}

/** El servicio devuelve avg_duration_ms 0.0 (y el resto null) cuando el universo no tiene acciones. */
function compararUniverso(real, sql, etiqueta) {
  assert.equal(real.count, sql.count, `${etiqueta}: count`);
  cercano(real.avg_duration_ms, sql.count === 0 ? 0 : sql.avgMs, REDONDEO_MS, `${etiqueta}: avg_duration_ms`);
  cercano(real.median_duration_ms, sql.medMs, REDONDEO_MS, `${etiqueta}: median_duration_ms`);
  cercano(real.p90_duration_ms, sql.p90Ms, REDONDEO_MS, `${etiqueta}: p90_duration_ms`);
  cercano(real.avg_amount_usd, sql.avgUsd, REDONDEO_USD, `${etiqueta}: avg_amount_usd`);
  cercano(real.median_amount_usd, sql.medUsd, REDONDEO_USD, `${etiqueta}: median_amount_usd`);
  cercano(real.p90_amount_usd, sql.p90Usd, REDONDEO_USD, `${etiqueta}: p90_amount_usd`);
}

/** Sesión contra la API real (cookie de sesión a mano): devuelve un GET que parsea el JSON. */
async function sesionApi() {
  const r = await fetch(`${API_URL}/api/login`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ username: "admin", password: "admin123" }),
  });
  assert.equal(r.status, 200, "login contra la API");
  const cookie = r.headers.getSetCookie().map((c) => c.split(";")[0]).join("; ");
  return async (ruta) => {
    const res = await fetch(`${API_URL}${ruta}`, { headers: { Cookie: cookie } });
    assert.equal(res.status, 200, `GET ${ruta}`);
    return res.json();
  };
}

function mismoDelta(real, esperado, etiqueta) {
  if (esperado === null) {
    assert.equal(real, null, `${etiqueta}: esperaba null y vino ${real}`);
    return;
  }
  assert.notEqual(real, null, `${etiqueta}: esperaba ${esperado} y vino null`);
  assert.ok(Math.abs(real - esperado) < 1e-6, `${etiqueta}: delta ${real} vs ${esperado}`);
}

/** El delta % que tiene que mostrar una acción, calculado del promedio que viaja con ella. */
function deltaEsperado(valor, promedio) {
  return valor === null || !(promedio > 0) ? null : ((valor - promedio) / promedio) * 100;
}

/** Los datos de la base que eligen los casos: tipos de acción, países con más usuarios y usuarios con más acciones. */
function datosDePrueba() {
const tipos = consultarSql("SELECT DISTINCT tipo_clave FROM acciones ORDER BY 1").map(([t]) => t);
const paisesGrandes = consultarSql("SELECT pais_codigo FROM usuarios GROUP BY 1 ORDER BY count(*) DESC, 1 LIMIT 10").map(([p]) => p);
const masActivos = consultarSql("SELECT usuario_id FROM acciones GROUP BY 1 ORDER BY count(*) DESC, 1 LIMIT 2").map(([u]) => u);
  return { tipos, paisesGrandes, masActivos };
}

module.exports = { validar, oraculo, javaStats, cercano, compararUniverso, sesionApi, mismoDelta, deltaEsperado, datosDePrueba, REDONDEO_MS, REDONDEO_USD };
