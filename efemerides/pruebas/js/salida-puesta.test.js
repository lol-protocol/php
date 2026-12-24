'use strict';

// La salida y la puesta del Sol: el cálculo contra JPL Horizons (datos/estatico/referencia-salidas.json) y lo que la página dice.

const test = require('node:test');
const assert = require('node:assert/strict');
const { cerca } = require('./ayudas.js');
const { E, P, con } = require('./ayudas-pagina.js');
const { salidas } = require('../../datos/estatico/referencia-salidas.json');

test('salidaYPuesta: las de Horizons, con menos de medio minuto de diferencia, también en los polos', () => {
  const estados = new Set();
  for (const r of salidas) {
    const sol = E.salidaYPuesta(r.jd, r.latitud, r.longitud);
    estados.add(sol.estado);
    for (const suceso of ['salida', 'puesta']) {
      const donde = `${suceso} en ${r.latitud}, ${r.longitud}, jd ${r.jd}`;
      if (r[suceso] === null) assert.equal(sol[suceso], null, donde);
      else cerca(sol[suceso], r[suceso], 0.5 / 1440, donde);
    }
  }
  assert.deepEqual([...estados].sort(), ['dia_polar', 'noche_polar', 'normal']);
});

test('salidaYPuesta: rechaza coordenadas y fechas que no valen', () => {
  assert.throws(() => E.salidaYPuesta(2451545, 91, 0), RangeError);
  assert.throws(() => E.salidaYPuesta(2451545, 0, 181), RangeError);
  assert.throws(() => E.salidaYPuesta(2451545, NaN, 0), RangeError);
  assert.throws(() => E.salidaYPuesta(0, 0, 0), RangeError);
});

test('la página: sin lugar no dice nada del Sol; con lugar, las dos horas en la zona escrita', () => {
  assert.equal(P.calcular(con({})).sol, '');
  const equinoccio = { anio: '2024', mes: '3', dia: '20', latitud: '0', longitud: '-75', zona: '-5' };
  assert.equal(P.calcular(con(equinoccio)).sol, 'Ese día el Sol sale a las 6:04 y se pone a las 18:11.');
  assert.match(P.calcular(con({ ...equinoccio, zona: '0' })).sol, /Ojo: la diferencia con UT que escribiste \(0 h\)/);
  assert.match(P.calcular(con({ ...equinoccio, longitud: '-179', zona: '13' })).sol, /^[^O]*$/, 'al otro lado del antimeridiano no avisa');
});

test('la página: el día y la noche polares', () => {
  const norte = { anio: '2024', latitud: '78', longitud: '15', zona: '1', dia: '21' };
  assert.equal(P.calcular(con({ ...norte, mes: '6' })).sol, 'Ese día el Sol no se pone.');
  assert.equal(P.calcular(con({ ...norte, mes: '12' })).sol, 'Ese día el Sol no sale.');
});

test('la página: una sola coordenada, una fuera de rango o una ilegible dan un error que se entiende', () => {
  assert.throws(() => P.calcular(con({ latitud: '4' })), /hacen falta la latitud y la longitud/);
  assert.throws(() => P.calcular(con({ longitud: '4' })), /hacen falta la latitud y la longitud/);
  assert.throws(() => P.calcular(con({ latitud: '95', longitud: '4' })), /latitud como un número/);
  assert.throws(() => P.calcular(con({ latitud: '4', longitud: P.ILEGIBLE })), /longitud como un número/);
});
