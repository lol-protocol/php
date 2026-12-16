'use strict';

// Validación de entradas: lo que no es un número finito, el 360 exacto y los argumentos de bajo nivel.

const test = require('node:test');
const assert = require('node:assert/strict');
const { E, cerca } = require('./ayudas.js');

test('un negativo diminuto no se redondea a 360: el grado queda en [0, 30) y la elongación en [0, 360)', () => {
  for (const x of [-1e-15, -1e-300, -Number.MIN_VALUE, -0]) {
    const g = E.signoDeLongitud(x);
    assert.equal(g.signo, 'aries', String(x));
    assert.ok(g.grado >= 0 && g.grado < 30, `grado ${g.grado}`);
    const f = E.faseLunar(0, x);
    assert.ok(f.elongacion >= 0 && f.elongacion < 360, `elongación ${f.elongacion}`);
    assert.equal(E.margenDeSigno(x).vecino, 'piscis');
  }
  for (const x of [359.99999999999994, 360 - 1e-13]) assert.equal(E.signoDeLongitud(x).signo, 'piscis');
});

test('las funciones de bajo nivel rechazan lo que no es un número (en vez de devolver NaN o null en silencio)', () => {
  const malos = [undefined, null, NaN, Infinity, -Infinity, '2000', true, {}, []];
  for (const m of malos) {
    const txt = String(typeof m === 'object' ? JSON.stringify(m) : m);
    assert.throws(() => E.diaJuliano(m, 1, 1, 'gregoriano'), TypeError, 'diaJuliano anio ' + txt);
    assert.throws(() => E.diaJuliano(2000, m, 1, 'gregoriano'), TypeError, 'diaJuliano mes ' + txt);
    assert.throws(() => E.diaJuliano(2000, 1, m, 'gregoriano'), TypeError, 'diaJuliano dia ' + txt);
    assert.throws(() => E.fechaDeDiaJuliano(m, 'gregoriano'), TypeError, 'fechaDeDiaJuliano ' + txt);
    assert.throws(() => E.deltaT(m), TypeError, 'deltaT ' + txt);
    assert.throws(() => E.ayanamsa(m), TypeError, 'ayanamsa ' + txt);
    assert.throws(() => E.incertidumbre('sol', m), TypeError, 'incertidumbre ' + txt);
    assert.throws(() => E.faseLunar(m, 0), TypeError, 'faseLunar sol ' + txt);
    assert.throws(() => E.faseLunar(0, m), TypeError, 'faseLunar luna ' + txt);
    assert.throws(() => E.margenDeSigno(m), TypeError, 'margenDeSigno ' + txt);
  }
  assert.throws(() => E.diaJuliano(2000, 1.5, 1, 'gregoriano'), TypeError);
  assert.throws(() => E.diaJuliano(1999.5, 1, 1, 'gregoriano'), TypeError);
  assert.throws(() => E.diaJuliano(2000, 0, 1, 'gregoriano'), RangeError);
  assert.throws(() => E.diaJuliano(2000, 13, 1, 'gregoriano'), RangeError);
  cerca(E.diaJuliano(2000, 1, 1.5, 'gregoriano'), 2451545.0, 1e-9); // el día con decimales sigue valiendo (es la hora)
  cerca(E.diaJuliano(-4712, 1, 1.5, 'juliano'), 0, 1e-9); // y los años fuera del rango del cálculo, para los ejemplos de Meeus
});
