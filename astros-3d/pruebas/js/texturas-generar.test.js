'use strict';

// generarTextura: tamaño, determinismo, sin costura en el meridiano y el color de las estrellas.

const test = require('node:test');
const assert = require('node:assert/strict');
const { T, ASTROS, ANCHO, ALTO, mediaCanal } = require('./ayudas-texturas.js');

test('generarTextura: tamaño, opacidad total y determinismo para todos los astros', () => {
  for (const a of ASTROS) {
    const x = T.generarTextura(a, ANCHO, ALTO);
    const y = T.generarTextura(a, ANCHO, ALTO);
    assert.equal(x.length, ANCHO * ALTO * 4, `${a.id}: tamaño`);
    assert.deepEqual(x, y, `${a.id}: no es determinista`);
    for (let i = 3; i < x.length; i += 4) assert.equal(x[i], 255, `${a.id}: alfa`);
  }
});

test('generarTextura: sin costura en el meridiano (primera y última columna parecidas)', () => {
  // Compara la columna 0 con la última: el ruido se muestrea sobre la esfera, así que
  // deben ser vecinas. Un valor alto delataría un salto en la longitud 0.
  for (const a of ASTROS.filter(x => x.id !== 'sol')) {
    const buf = T.generarTextura(a, ANCHO, ALTO);
    let dif = 0;
    for (let y = 0; y < ALTO; y++) {
      const i0 = (y * ANCHO) * 4, i1 = (y * ANCHO + ANCHO - 1) * 4;
      dif += Math.abs(buf[i0] - buf[i1]) + Math.abs(buf[i0 + 2] - buf[i1 + 2]);
    }
    const media = dif / (ALTO * 2);
    assert.ok(media < 60, `${a.id}: diferencia media en la costura ${media.toFixed(1)}`);
  }
});

test('generarTextura: cada astro tiene algo de contraste (no es un color plano)', () => {
  for (const a of ASTROS) {
    const buf = T.generarTextura(a, ANCHO, ALTO);
    let min = 255, max = 0;
    for (let i = 0; i < buf.length; i += 4) {
      const l = buf[i] + buf[i + 1] + buf[i + 2];
      if (l < min) min = l;
      if (l > max) max = l;
    }
    assert.ok(max - min > 12, `${a.id}: rango de luminancia ${max - min}`);
  }
});

test('las estrellas toman su color propio: Sirio azulado, Betelgeuse rojizo', () => {
  const sirio = ASTROS.find(a => a.id === 'sirio');
  const betel = ASTROS.find(a => a.id === 'betelgeuse');
  const bs = T.generarTextura(sirio, ANCHO, ALTO);
  const bb = T.generarTextura(betel, ANCHO, ALTO);
  assert.ok(mediaCanal(bs, 2) > mediaCanal(bs, 0), 'Sirio debe tener más azul que rojo');
  assert.ok(mediaCanal(bb, 0) > mediaCanal(bb, 2) + 40, 'Betelgeuse debe tener mucho más rojo que azul');
});

test('Jápeto tiene un hemisferio oscuro y otro claro', () => {
  const japeto = ASTROS.find(a => a.id === 'japeto');
  const buf = T.generarTextura(japeto, 256, 64);
  const brillo = (u0, u1) => {
    let s = 0, n = 0;
    for (let y = 0; y < 64; y++) {
      for (let x = Math.floor(u0 * 256); x < Math.floor(u1 * 256); x++) {
        const i = (y * 256 + x) * 4;
        s += buf[i] + buf[i + 1] + buf[i + 2];
        n += 3;
      }
    }
    return s / n;
  };
  const oscuro = brillo(0.0, 0.1);   // el hemisferio oscuro está centrado en u = 0
  const claro = brillo(0.45, 0.55);  // y el claro en u = 0,5
  assert.ok(claro > oscuro * 1.5, `claro ${claro.toFixed(0)} frente a oscuro ${oscuro.toFixed(0)}`);
});

test('una estrella con color propio lo usa; sin él, usa el de su temperatura', () => {
  const base = { id: 'prueba', temperatura_superficial_k: 5800, textura: { tipo: 'estrella', granulos: 6, escala: 4 } };
  const conColor = { id: 'prueba', temperatura_superficial_k: 5800, textura: { tipo: 'estrella', granulos: 6, escala: 4, color: '#6f9bff' } };
  const a = T.generarTextura(base, ANCHO, ALTO);
  const b = T.generarTextura(conColor, ANCHO, ALTO);
  assert.ok(mediaCanal(a, 0) > mediaCanal(a, 2), 'sin color propio debe verse cálida (5800 K)');
  assert.ok(mediaCanal(b, 2) > mediaCanal(b, 0), 'con #6f9bff debe verse azul');
});

test('las texturas de las estrellas son distintas entre sí por su color', () => {
  const medias = ASTROS.filter(a => a.categoria === 'sol').map(a => {
    const buf = T.generarTextura(a, ANCHO, ALTO);
    return [0, 1, 2].map(c => Math.round(mediaCanal(buf, c) / 4)).join(',');
  });
  assert.ok(new Set(medias).size >= medias.length - 3, 'demasiadas estrellas con el mismo color medio');
});
