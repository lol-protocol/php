'use strict';

// La exactitud medida contra JPL Horizons: solo el modelo (TT), de punta a punta (con ΔT) y el cambio de tabla.

const test = require('node:test');
const assert = require('node:assert/strict');
const { E, MODELO, REFERENCIA, diferencia } = require('./ayudas.js');

test('contra JPL Horizons: todos los cuerpos en las 157 fechas quedan a menos de 1° (solo el modelo, en TT)', () => {
  assert.ok(REFERENCIA.jds.length >= 150);
  const peor = {};
  for (const jdTT of REFERENCIA.jds) {
    const anio = 2000 + (jdTT - 2451545) / 365.25;
    const jdUT = jdTT - E.deltaT(jdTT) / 86400; // Horizons da TT: longitudes() espera UT y vuelve a sumar ΔT
    const l = E.longitudes(jdUT);
    for (const c of E.CUERPOS) {
      const d = Math.abs(diferencia(l[c], REFERENCIA.longitudes[c][String(jdTT)]));
      assert.ok(d < 1, `${c} a ${anio.toFixed(0)}: ${d}`);
      peor[c] = Math.max(peor[c] || 0, d);
    }
  }
  assert.deepEqual(Object.keys(peor).sort(), [...E.CUERPOS].sort());
});

test('contra JPL Horizons, de punta a punta (con ΔT): cada cuerpo queda dentro de la incertidumbre que declara el modelo', () => {
  const peor = {};
  for (const jd of REFERENCIA.jds) {
    const l = E.longitudes(jd);
    for (const c of E.CUERPOS) {
      const d = Math.abs(diferencia(l[c], REFERENCIA.longitudes_ut[c][String(jd)]));
      const tope = E.incertidumbre(c, jd);
      assert.ok(d <= tope, `${c} a ${(2000 + (jd - 2451545) / 365.25).toFixed(0)}: ${d.toFixed(3)}° pasa su incertidumbre de ${tope}°`);
      assert.ok(tope < 1, `${c}: la incertidumbre declarada (${tope}°) no puede pasar de 1°`);
      const k = c + ':' + tope;
      peor[k] = Math.max(peor[k] || 0, d);
    }
  }
  // La incertidumbre no puede ser holgada sin medida: en cada cuerpo y tramo con datos, lo declarado es a lo sumo
  // 2,5 veces lo medido más 0,03° (si no, avisaría de «dudoso» donde no hace falta).
  for (const [k, medido] of Object.entries(peor)) {
    const tope = Number(k.split(':')[1]);
    assert.ok(tope <= medido * 2.5 + 0.03, `${k}: se declara ${tope}° y lo peor medido es ${medido.toFixed(3)}°`);
  }
});

test('contra JPL Horizons: entre 1800 y 2050 el error es de pocas centésimas de grado, salvo Júpiter y Saturno (< 0,25°)', () => {
  let n = 0;
  for (const jdTT of REFERENCIA.jds) {
    if (jdTT < 2378496.5 || jdTT > 2469807.5) continue;
    const l = E.longitudes(jdTT - E.deltaT(jdTT) / 86400);
    for (const c of E.CUERPOS) {
      const d = Math.abs(diferencia(l[c], REFERENCIA.longitudes[c][String(jdTT)]));
      assert.ok(d < (c === 'jupiter' || c === 'saturno' ? 0.25 : 0.05), `${c}: ${d}`);
    }
    n++;
  }
  assert.ok(n >= 60, `solo ${n} fechas entre 1800 y 2050`);
});

test('la referencia es independiente de la precesión: sin ella el error pasa de 1° (control negativo)', () => {
  // Si alguien quitara la precesión, las pruebas de arriba tendrían que fallar: se comprueba que esa cuenta cambia mucho.
  const jdTT = REFERENCIA.jds.find((j) => j < 2451545 - 36525 * 10);
  const l = E.longitudes(jdTT - E.deltaT(jdTT) / 86400);
  const t = (jdTT - 2451545) / 36525;
  const precesion = (MODELO.precesion_segundos[0] * t + MODELO.precesion_segundos[1] * t * t) / 3600;
  assert.ok(Math.abs(precesion) > 1, `precesión ${precesion}`);
  const sinPrecesion = ((l.sol - precesion) % 360 + 360) % 360;
  assert.ok(Math.abs(diferencia(sinPrecesion, REFERENCIA.longitudes.sol[String(jdTT)])) > 1);
});

test('las tablas del JPL cambian en 1800 y en 2050: el salto en el cambio de tabla no pasa de 0,6°', () => {
  for (const jd of [2451545.0 - 36525 * 2, 2451545.0 + 36525 * 0.5]) {
    const antes = E.longitudes(jd - 0.001);
    const despues = E.longitudes(jd + 0.001);
    for (const c of E.CUERPOS) {
      assert.ok(Math.abs(diferencia(despues[c], antes[c])) < (c === 'luna' ? 0.1 : 0.6), `${c} en ${jd}`);
    }
  }
});
