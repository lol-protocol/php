// Ayudantes de src/nucleo/numeros.js: redondeo, ángulos y vectores.
import test from 'node:test';
import assert from 'node:assert/strict';
import { girarVector, radianes, redondear, unitario } from '../src/nucleo/numeros.js';

test('redondear usa un decimal por defecto y nunca deja -0', () => {
  assert.equal(redondear(1.26), 1.3);
  assert.equal(redondear(1.256, 2), 1.26);
  assert.ok(Object.is(redondear(-0.01), 0));
});

test('girarVector gira en radianes y unitario deja largo 1', () => {
  const [x, y] = girarVector([1, 0], radianes(90));
  assert.ok(Math.abs(x) < 1e-12 && Math.abs(y - 1) < 1e-12);
  assert.deepEqual(unitario([3, 4]), [0.6, 0.8]);
  assert.deepEqual(unitario([0, 0]), [0, 0]);
});
