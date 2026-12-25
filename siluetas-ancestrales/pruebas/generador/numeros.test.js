// Ayudantes de src/nucleo/numeros.js: redondeo, ángulos y vectores.
import test from 'node:test';
import assert from 'node:assert/strict';
import { girarVector, interpolar, radianes, redondear, unitario } from '../../src/nucleo/numeros.js';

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

test('interpolar da el valor entre los dos puntos vecinos y, fuera de la tabla, el del extremo', () => {
  const tabla = [[0, 10], [2, 20], [4, 0]];
  assert.deepEqual([-1, 0, 1, 2, 3, 4, 9].map((v) => interpolar(tabla, v)), [10, 10, 15, 20, 10, 0, 0]);
  // Un perfil guarda [ancho, altura]: se busca por el segundo y se devuelve el primero.
  assert.equal(interpolar([[5, 100], [15, 200]], 150, 1, 0), 10);
});
