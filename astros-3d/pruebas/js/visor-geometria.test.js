'use strict';

// La geometría pura del visor (js/visor/geometria.js y matrices.js): lo que se sube a la GPU, sin WebGL.

const test = require('node:test');
const assert = require('node:assert/strict');

const G = require('../../js/visor/geometria.js');
const M = require('../../js/visor/matrices.js');

test('la esfera tiene (nLat+1)(nLon+1) vértices de 5 valores y 6 índices por celda', () => {
  const e = G.datosDeEsfera(4, 8);
  assert.equal(e.paso, 5);
  assert.equal(e.vertices.length, 5 * 5 * 9);
  assert.equal(e.indices.length, 6 * 4 * 8);
});

test('todos los vértices de la esfera están a distancia 1 y sus UV en [0, 1]', () => {
  const e = G.datosDeEsfera(12, 24);
  for (let k = 0; k < e.vertices.length; k += 5) {
    assert.ok(Math.abs(Math.hypot(e.vertices[k], e.vertices[k + 1], e.vertices[k + 2]) - 1) < 1e-6);
    assert.ok(e.vertices[k + 3] >= 0 && e.vertices[k + 3] <= 1);
    assert.ok(e.vertices[k + 4] >= 0 && e.vertices[k + 4] <= 1);
  }
});

test('los triángulos de la esfera miran hacia fuera (cara de frente CCW)', () => {
  const e = G.datosDeEsfera(8, 16);
  const p = k => [e.vertices[k * 5], e.vertices[k * 5 + 1], e.vertices[k * 5 + 2]];
  let hacia = 0;
  for (let t = 0; t < e.indices.length; t += 3) {
    const [a, b, c] = [p(e.indices[t]), p(e.indices[t + 1]), p(e.indices[t + 2])];
    const u = [b[0] - a[0], b[1] - a[1], b[2] - a[2]];
    const v = [c[0] - a[0], c[1] - a[1], c[2] - a[2]];
    const n = [u[1] * v[2] - u[2] * v[1], u[2] * v[0] - u[0] * v[2], u[0] * v[1] - u[1] * v[0]];
    if (n[0] * a[0] + n[1] * a[1] + n[2] * a[2] >= 0) hacia++;
  }
  assert.equal(hacia, e.indices.length / 3);
});

test('el anillo va del radio interior al exterior, en el plano XZ, con u = 0 dentro y 1 fuera', () => {
  const a = G.datosDeAnillo(1.5, 2.5);
  assert.equal(a.paso, 5);
  assert.equal(a.indices.length, 6 * 256);
  for (let k = 0; k < a.vertices.length; k += 10) {
    assert.equal(a.vertices[k + 1], 0);
    assert.ok(Math.abs(Math.hypot(a.vertices[k], a.vertices[k + 2]) - 1.5) < 1e-5);
    assert.equal(a.vertices[k + 3], 0);
    assert.ok(Math.abs(Math.hypot(a.vertices[k + 5], a.vertices[k + 7]) - 2.5) < 1e-5);
    assert.equal(a.vertices[k + 8], 1);
  }
});

test('mult con la identidad no cambia la matriz, y trasladar mueve solo z', () => {
  const m = M.mult(M.rotX(0.3), M.rotY(0.7));
  assert.deepEqual(Array.from(M.mult(M.identidad(), m)), Array.from(m));
  assert.deepEqual(Array.from(M.mult(m, M.identidad())), Array.from(m));
  const t = M.trasladar(-3);
  assert.equal(t[14], -3);
  assert.equal(t[12], 0);
});

test('rotacion3 toma la parte 3x3 de rotación en el orden de uniform mat3', () => {
  const r = M.rotacion3(M.mult(M.rotX(0.5), M.rotY(0.2)));
  assert.equal(r.length, 9);
  const m = M.mult(M.rotX(0.5), M.rotY(0.2));
  assert.deepEqual(Array.from(r), [m[0], m[1], m[2], m[4], m[5], m[6], m[8], m[9], m[10]]);
});

test('inclinadoYGirado gira sobre el eje Y y luego inclina ese eje sobre X', () => {
  // El polo norte (0, 1, 0) no se mueve al girar, y con 90° de inclinación queda mirando a la cámara (+z).
  const m = M.inclinadoYGirado(Math.PI / 2, 1.3);
  [0, 0, 1].forEach((esperado, fila) => assert.ok(Math.abs(m[4 + fila] - esperado) < 1e-6, `componente ${fila}: ${m[4 + fila]}`));
});
