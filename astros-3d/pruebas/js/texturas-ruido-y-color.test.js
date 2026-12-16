'use strict';

// Las funciones de ruido y de color de js/texturas: colores, semillas, rampas y temperatura.

const test = require('node:test');
const assert = require('node:assert/strict');
const { T, ASTROS, ANCHO, ALTO, mediaCanal } = require('./ayudas-texturas.js');

test('hexARgb convierte #rrggbb a tres canales', () => {
  assert.deepEqual(T.hexARgb('#ff8000'), [255, 128, 0]);
  assert.deepEqual(T.hexARgb('#000000'), [0, 0, 0]);
});

test('crearRng con la misma semilla da la misma secuencia', () => {
  const a = T.crearRng(42), b = T.crearRng(42), c = T.crearRng(43);
  const sa = [a(), a(), a()], sb = [b(), b(), b()], sc = [c(), c(), c()];
  assert.deepEqual(sa, sb);
  assert.notDeepEqual(sa, sc);
  for (const v of sa) assert.ok(v >= 0 && v < 1);
});

test('semillaDe es estable y distingue ids', () => {
  assert.equal(T.semillaDe('marte'), T.semillaDe('marte'));
  assert.notEqual(T.semillaDe('marte'), T.semillaDe('venus'));
});

test('rampa devuelve los extremos y el punto medio de una paleta de dos colores', () => {
  const p = [[0, 0, 0], [200, 100, 50]];
  assert.deepEqual(T.rampa(p, 0), [0, 0, 0]);
  assert.deepEqual(T.rampa(p, 0.5), [100, 50, 25]);
  // Fuera de [0, 1] se sujeta al extremo: no se sale de la paleta.
  const fuera = T.rampa(p, 2);
  [200, 100, 50].forEach((v, i) => assert.ok(Math.abs(fuera[i] - v) < 0.01, `canal ${i}: ${fuera[i]}`));
});

test('temperaturaARgb: frío anaranjado, sol casi blanco, caliente azulado', () => {
  const [r3, g3, b3] = T.temperaturaARgb(3000);
  assert.equal(r3, 255);
  assert.ok(r3 > g3 && g3 > b3, '3000 K debe ser rojo-anaranjado');

  const [r6, g6, b6] = T.temperaturaARgb(6500);
  assert.ok(Math.min(r6, g6, b6) > 230, '6500 K debe ser casi blanco');

  const [r2, , b2] = T.temperaturaARgb(20000);
  assert.equal(b2, 255);
  assert.ok(b2 > r2, '20000 K debe ser azulado');
});

test('temperaturaARgb sujeta valores fuera de rango, sin NaN', () => {
  for (const k of [0, 500, 1000, 40000, 1e6]) {
    for (const c of T.temperaturaARgb(k)) {
      assert.ok(Number.isInteger(c) && c >= 0 && c <= 255, `K=${k}: canal ${c}`);
    }
  }
});
