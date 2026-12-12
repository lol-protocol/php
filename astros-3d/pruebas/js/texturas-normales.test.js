'use strict';

// El mapa de normales del relieve y cuánto relieve tiene cada astro.

const test = require('node:test');
const assert = require('node:assert/strict');
const { T, ASTROS, ANCHO, ALTO, mediaCanal } = require('./ayudas-texturas.js');

// ---------- Mapa de normales ----------

function decodificar(buf, i) {
  return [buf[i * 4], buf[i * 4 + 1], buf[i * 4 + 2]].map(c => (c / 255) * 2 - 1);
}

test('normalesDeAltura: un terreno plano da la normal recta (0, 0, 1) en todas partes', () => {
  const ancho = 32, alto = 16;
  const plano = new Float32Array(ancho * alto).fill(0.5);
  const n = T.normalesDeAltura(plano, ancho, alto, 0.2);
  for (let i = 0; i < ancho * alto; i++) {
    const [x, y, z] = decodificar(n, i);
    assert.ok(Math.abs(x) < 0.01 && Math.abs(y) < 0.01 && z > 0.99, `píxel ${i}: ${x}, ${y}, ${z}`);
    assert.equal(n[i * 4 + 3], 255);
  }
});

test('normalesDeAltura: en una loma, la normal apunta hacia fuera de ella (este a la derecha, norte arriba)', () => {
  const ancho = 64, alto = 32;
  const loma = new Float32Array(ancho * alto);
  for (let y = 0; y < alto; y++) {
    for (let x = 0; x < ancho; x++) {
      const dx = x - 32, dy = y - 16;
      loma[y * ancho + x] = 0.5 + 0.3 * Math.exp(-(dx * dx + dy * dy) / 40);
    }
  }
  const n = T.normalesDeAltura(loma, ancho, alto, 0.2);
  const [ex] = decodificar(n, 16 * ancho + 38);   // al este del centro (x mayor)
  const [ox] = decodificar(n, 16 * ancho + 26);   // al oeste
  const [, nn] = decodificar(n, 22 * ancho + 32); // al norte (fila mayor: el norte está en las filas altas)
  const [, ss] = decodificar(n, 10 * ancho + 32); // al sur
  assert.ok(ex > 0.02, `este: nx = ${ex}`);
  assert.ok(ox < -0.02, `oeste: nx = ${ox}`);
  assert.ok(nn > 0.02, `norte: ny = ${nn}`);
  assert.ok(ss < -0.02, `sur: ny = ${ss}`);
});

test('normalesDeAltura: las normales tienen longitud 1 (salvo el redondeo a 8 bits) y no salen NaN, ni en los polos', () => {
  const lun = ASTROS.find(a => a.id === 'luna');
  const n = T.generarNormales(lun, 128, 64);
  for (let i = 0; i < 128 * 64; i++) {
    const v = decodificar(n, i);
    const largo = Math.hypot(...v);
    assert.ok(Math.abs(largo - 1) < 0.03, `píxel ${i}: longitud ${largo}`);
    assert.ok(v[2] > 0.3, `píxel ${i}: la normal no puede apuntar casi hacia dentro (z = ${v[2]})`);
  }
});

test('normalesDeAltura: sin costura en el meridiano; una loma sobre el borde de la textura da normales opuestas a cada lado', () => {
  const ancho = 64, alto = 32;
  const loma = new Float32Array(ancho * alto);
  for (let y = 0; y < alto; y++) {
    for (let x = 0; x < ancho; x++) {
      const dx = Math.min(x, ancho - x);   // la loma está centrada en x = 0, que es el mismo punto que x = 64
      const dy = y - 16;
      loma[y * ancho + x] = 0.5 + 0.3 * Math.exp(-(dx * dx + dy * dy) / 40);
    }
  }
  const n = T.normalesDeAltura(loma, ancho, alto, 0.2);
  const [derecha] = decodificar(n, 16 * ancho + 4);
  const [izquierda] = decodificar(n, 16 * ancho + (ancho - 4));
  assert.ok(derecha > 0.02 && izquierda < -0.02, `a un lado ${derecha}, al otro ${izquierda}`);
});

test('normalesDeAltura: la inclinación está limitada, así que ni un cráter diminuto da una pared vertical', () => {
  const ancho = 32, alto = 16;
  const escalon = new Float32Array(ancho * alto);
  for (let y = 0; y < alto; y++) for (let x = 0; x < ancho; x++) escalon[y * ancho + x] = x < 16 ? 0 : 1;
  const n = T.normalesDeAltura(escalon, ancho, alto, 5);
  for (let i = 0; i < ancho * alto; i++) {
    const [, , z] = decodificar(n, i);
    assert.ok(z > 0.9, `z = ${z}: más inclinada que el tope`);
  }
});

test('generarNormales: solo los rocosos y helados las tienen; los helados, con menos relieve que los rocosos', () => {
  for (const a of ASTROS) {
    const n = T.generarNormales(a, 64, 32);
    const debeTener = a.textura.tipo === 'rocoso' || a.textura.tipo === 'hielo';
    assert.equal(n !== null, debeTener, a.id);
  }
  const inclinacion = a => {
    const n = T.generarNormales(a, 128, 64);
    let s = 0;
    for (let i = 0; i < 128 * 64; i++) { const [x, y] = decodificar(n, i); s += Math.hypot(x, y); }
    return s / (128 * 64);
  };
  const roca = JSON.parse(JSON.stringify(ASTROS.find(a => a.id === 'luna')));
  const hielo = JSON.parse(JSON.stringify(roca));
  hielo.textura.tipo = 'hielo';
  assert.ok(inclinacion(hielo) < inclinacion(roca), 'con los mismos cráteres, el hielo debe estar menos inclinado');
});

test('textura.relieve ajusta la fuerza astro por astro (0 = liso)', () => {
  const lun = JSON.parse(JSON.stringify(ASTROS.find(a => a.id === 'luna')));
  lun.textura.relieve = 0;
  const n = T.generarNormales(lun, 64, 32);
  for (let i = 0; i < 64 * 32; i++) {
    const [x, y] = decodificar(n, i);
    assert.ok(Math.abs(x) < 0.01 && Math.abs(y) < 0.01);
  }
});
