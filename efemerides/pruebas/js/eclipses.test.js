'use strict';

// Los eclipses contra los catálogos de la NASA (datos/estatico/referencia-eclipses.json), y la búsqueda de los cercanos.

const test = require('node:test');
const assert = require('node:assert/strict');

const E = require('../../js/efemerides.js');
const { eclipseDeLunacion } = require('../../js/nucleo/eclipses.js');
const referencia = require('../../datos/estatico/referencia-eclipses.json');

const CLASES = { sol: { T: 'total', A: 'anular', H: 'hibrido', P: 'parcial' }, luna: { T: 'total', P: 'parcial', N: 'penumbral' } };

function calculadoPara([astro, anio, mes, dia, hora]) {
  const gregoriano = anio > 1582 || (anio === 1582 && (mes > 10 || (mes === 10 && dia >= 15)));
  const jd = E.diaJuliano(anio, mes, dia, gregoriano ? 'gregoriano' : 'juliano') + hora / 24;
  const medio = astro === 'sol' ? 0 : 0.5;
  const k = Math.round((jd - 2451550.09766) / 29.530588861 - medio) + medio;
  return { jd, e: eclipseDeLunacion(k, astro) };
}

test('están los eclipses del catálogo, con el instante a menos de 4 minutos y gamma a menos de 0,01', () => {
  const faltan = [];
  let distintos = 0;
  for (const fila of referencia.eclipses) {
    const [astro, anio, mes, dia, , , tipo, gamma] = fila;
    const { jd, e } = calculadoPara(fila);
    if (!e) { faltan.push(`${astro} ${anio}-${mes}-${dia} ${tipo} ${gamma}`); continue; }
    assert.ok(Math.abs(e.jd_tt - jd) * 1440 < 4, `${astro} ${anio}-${mes}-${dia}: ${(e.jd_tt - jd) * 1440} min`);
    assert.ok(Math.abs(e.gamma - gamma) < 0.01, `${astro} ${anio}-${mes}-${dia}: gamma ${e.gamma}`);
    if (e.clase !== CLASES[astro][tipo]) distintos++;
  }
  // Los casos al límite entre dos clases: dos penumbrales que apenas rozan y siete de clase dudosa.
  assert.ok(faltan.length <= 2, faltan.join('; '));
  assert.ok(distintos <= 7, `${distintos} de clase distinta`);
});

test('eclipses conocidos: el total de Sol del 8 de abril de 2024 y el total de Luna del 14 de marzo de 2025', () => {
  const jd = E.diaJuliano(2024, 6, 1, 'gregoriano');
  const c = E.eclipsesCercanos(jd);
  assert.equal(c.sol.anterior.clase, 'total');
  assert.deepEqual(E.fechaDeDiaJuliano(c.sol.anterior.jd, 'gregoriano').mes, 4);
  assert.equal(Math.floor(E.fechaDeDiaJuliano(c.sol.anterior.jd, 'gregoriano').dia), 8);
  const luna = E.eclipsesCercanos(E.diaJuliano(2025, 1, 1, 'gregoriano')).luna.siguiente;
  assert.equal(luna.clase, 'total');
  assert.equal(Math.floor(E.fechaDeDiaJuliano(luna.jd, 'gregoriano').dia), 14);
});

test('el anterior queda antes, el siguiente después, y en los bordes del rango puede no haber', () => {
  for (const jd of [E.JD_MINIMO, E.diaJuliano(1066, 10, 14, 'juliano'), 2451545, E.JD_MAXIMO]) {
    for (const lados of Object.values(E.eclipsesCercanos(jd))) {
      if (lados.anterior) assert.ok(lados.anterior.jd < jd);
      if (lados.siguiente) assert.ok(lados.siguiente.jd >= jd);
    }
  }
  assert.equal(E.eclipsesCercanos(E.JD_MINIMO).sol.anterior, null);
  assert.equal(E.eclipsesCercanos(E.JD_MAXIMO).luna.siguiente, null);
  assert.throws(() => E.eclipsesCercanos(0), RangeError);
});
