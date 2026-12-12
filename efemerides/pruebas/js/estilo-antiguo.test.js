'use strict';

// El año de «estilo antiguo» (empieza el 25 de marzo) y la doble fecha.

const test = require('node:test');
const assert = require('node:assert/strict');
const { E } = require('./ayudas.js');

test('estilo antiguo: el año que empieza el 25 de marzo y la doble fecha', () => {
  assert.equal(E.anioDeEstiloAntiguo(1731, 2, 1), 1732);
  assert.equal(E.anioDeEstiloAntiguo(1731, 3, 24), 1732);
  assert.equal(E.anioDeEstiloAntiguo(1731, 3, 25), 1731);
  assert.equal(E.anioDeEstiloAntiguo(1731, 12, 31), 1731);
  assert.equal(E.anioDeEstiloAntiguo(1731, 1, 1), 1732);
  assert.equal(E.dobleFecha(1731, 2, 1), '1731/32');
  assert.equal(E.dobleFecha(1704, 1, 1), '1704/05');
  assert.equal(E.dobleFecha(1699, 1, 1), '1699/1700');
  assert.equal(E.dobleFecha(1731, 3, 24), '1731/32');
  assert.equal(E.dobleFecha(1731, 3, 25), null);
  assert.equal(E.dobleFecha(1731, 7, 4), null);
  assert.throws(() => E.anioDeEstiloAntiguo(1731.5, 2, 1));
  assert.throws(() => E.dobleFecha(1731, 'feb', 1));
});

test('anioDesdeMarzo: 1 de febrero de «1731» se calcula como 1 de febrero de 1732, y solo con el calendario juliano', () => {
  const antiguo = E.posicionesDeUnaFecha(1731, 2, 1, 'juliano', { anioDesdeMarzo: true });
  const moderno = E.posicionesDeUnaFecha(1732, 2, 1, 'juliano');
  assert.equal(antiguo.jd, moderno.jd);
  assert.deepEqual(antiguo.fecha_calculada, { anio: 1732, mes: 2, dia: 1, calendario: 'juliano' });
  // Sin la opción, es el año 1731 y la fecha calculada lo dice.
  const sin = E.posicionesDeUnaFecha(1731, 2, 1, 'juliano');
  assert.notEqual(sin.jd, antiguo.jd);
  assert.deepEqual(sin.fecha_calculada, { anio: 1731, mes: 2, dia: 1, calendario: 'juliano' });
  // Del 25 de marzo en adelante el año no cambia.
  assert.equal(E.posicionesDeUnaFecha(1731, 3, 25, 'juliano', { anioDesdeMarzo: true, hora: 12 }).fecha_calculada.anio, 1731);
  assert.equal(E.posicionesDeUnaFecha(1731, 3, 24, 'juliano', { anioDesdeMarzo: true, hora: 12 }).fecha_calculada.anio, 1732);
  assert.throws(() => E.posicionesDeUnaFecha(1731, 2, 1, 'gregoriano', { anioDesdeMarzo: true }), /solo vale con el calendario 'juliano'/);
  assert.throws(() => E.posicionesDeUnaFecha(3000, 2, 1, 'juliano', { anioDesdeMarzo: true }), RangeError); // pasaría a 3001
});

test('anioDesdeMarzo solo acepta verdadero o falso; el estilo antiguo, años desde 1 y fechas con mes y día posibles', () => {
  for (const x of ['no', 'false', 1, 0, null, {}]) {
    assert.throws(() => E.posicionesDeUnaFecha(1731, 2, 1, 'juliano', { anioDesdeMarzo: x }), TypeError, String(x));
  }
  assert.equal(E.posicionesDeUnaFecha(1731, 2, 1, 'juliano', { anioDesdeMarzo: false }).fecha_calculada.anio, 1731);
  assert.equal(E.posicionesDeUnaFecha(1731, 2, 1, 'juliano', { anioDesdeMarzo: undefined }).fecha_calculada.anio, 1731);
  for (const [a, m, d] of [[0, 2, 1], [-44, 3, 15], [1731, 0, 1], [1731, 13, 1], [1731, 2, 0], [1731, 2, 32]]) {
    assert.throws(() => E.anioDeEstiloAntiguo(a, m, d), RangeError, `${a}-${m}-${d}`);
    assert.throws(() => E.dobleFecha(a, m, d), RangeError, `${a}-${m}-${d}`);
  }
});
