'use strict';

// Las funciones de ruido y de color de js/texturas: colores, semillas, rampas y temperatura.

const test = require('node:test');
const assert = require('node:assert/strict');
const { T, ASTROS, ANCHO, ALTO } = require('./ayudas-texturas.js');
const { transicion } = require('../../js/texturas/ruido.js');
const { hexARgb } = require('../../js/texturas/color.js');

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

// ruido3 está escrito sin bucles para que sea rápido. Esta es la versión directa: las dos deben dar el mismo número exacto.
function ruido3DeReferencia(x, y, z, semilla) {
  const base = [x, y, z].map(Math.floor);
  const f = [x, y, z].map((c, i) => { const t = c - base[i]; return t * t * (3 - 2 * t); });
  let r = 0;
  for (let dz = 0; dz < 2; dz++) {
    for (let dy = 0; dy < 2; dy++) {
      for (let dx = 0; dx < 2; dx++) {
        let h = Math.imul(base[0] + dx, 374761393) + Math.imul(base[1] + dy, 668265263) +
          Math.imul(base[2] + dz, 2147483647) + Math.imul(semilla, 1274126177);
        h = Math.imul(h ^ (h >>> 13), 1103515245);
        h ^= h >>> 16;
        r += (dx ? f[0] : 1 - f[0]) * (dy ? f[1] : 1 - f[1]) * (dz ? f[2] : 1 - f[2]) * ((h >>> 0) / 4294967296);
      }
    }
  }
  return r;
}

test('ruido3 da exactamente lo mismo que la versión directa, también con coordenadas negativas', () => {
  const rng = T.crearRng(7);
  for (let i = 0; i < 20000; i++) {
    const [x, y, z] = [0, 0, 0].map(() => (rng() - 0.5) * 200);
    const semilla = Math.floor(rng() * 4294967296);
    assert.equal(T.ruido3(x, y, z, semilla), ruido3DeReferencia(x, y, z, semilla));
  }
});

test('muestraEsfera no depende de lo que se pidió antes (recuerda la última fila y columna)', () => {
  const primera = T.muestraEsfera(0.3, 0.6, 3, 5, 4);
  T.muestraEsfera(0.3, 0.1, 3, 5, 4);
  T.muestraEsfera(0.8, 0.6, 3, 5, 4);
  assert.equal(T.muestraEsfera(0.3, 0.6, 3, 5, 4), primera);
});

test('transicion: 0 antes, 1 después y nunca fuera de [0, 1]', () => {
  assert.equal(transicion(0.5, 0.8, 0.12), 0);
  assert.equal(transicion(0.86, 0.8, 0.12).toFixed(6), '0.500000');
  assert.equal(transicion(1, 0.8, 0.12), 1);
});

test('los casquetes cubren el polo entero con su color (antes la mezcla se invertía y el polo de la Tierra salía negro)', () => {
  for (const [id, clave, peso] of [['tierra', 'hielo', 1], ['marte', 'casquetes', 0.9], ['caronte', 'casquetes', 0.9]]) {
    const astro = ASTROS.find(a => a.id === id);
    const t = T.generarTextura(astro, ANCHO, ALTO);
    const color = hexARgb(astro.textura[clave]);
    for (const fila of [0, ALTO - 1]) {
      for (let canal = 0; canal < 3; canal++) {
        const obtenido = t[fila * ANCHO * 4 + canal];
        const lejos = Math.abs(obtenido - color[canal]);
        assert.ok(lejos <= 255 * (1 - peso) + 1, `${id}, fila ${fila}, canal ${canal}: ${obtenido}, esperado cerca de ${color[canal]}`);
      }
    }
  }
});
