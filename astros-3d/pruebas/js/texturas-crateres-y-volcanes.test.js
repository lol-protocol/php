'use strict';

// Cráteres planos y manchas volcánicas de Ío: pocos, anchos y suaves (la preferencia de quien lo usa).

const test = require('node:test');
const assert = require('node:assert/strict');
const { T, ASTROS, ANCHO, ALTO, mediaCanal } = require('./ayudas-texturas.js');

// ---------- Cráteres planos, sin escalones ni hoyitos ----------

test('formaCrater: -1 en el centro, sin escalón en el borde y 0 lejos del cráter', () => {
  assert.equal(T.formaCrater(0), -1);
  assert.equal(T.formaCrater(1.3), 0);
  assert.equal(T.formaCrater(5), 0);
  // Continua en el borde (d = 1): un escalón ahí se veía como un disco de borde duro.
  assert.ok(Math.abs(T.formaCrater(0.999) - T.formaCrater(1.001)) < 0.01, `salto en el borde: ${T.formaCrater(0.999)} frente a ${T.formaCrater(1.001)}`);
  // Y sin saltos en ningún otro punto: entre dos muestras muy cercanas, la diferencia es pequeña.
  for (let d = 0; d < 1.35; d += 0.005) {
    assert.ok(Math.abs(T.formaCrater(d + 0.005) - T.formaCrater(d)) < 0.08, `salto en d = ${d.toFixed(3)}`);
  }
});

test('valorCrater: el cráter oscurece poco (nada de agujeros negros) y el reborde apenas se insinúa', () => {
  assert.ok(T.valorCrater(0) >= -0.08, `centro: ${T.valorCrater(0)}`);
  assert.ok(T.valorCrater(0) < 0, 'el centro debe oscurecerse algo');
  let rebordeMaximo = 0;
  for (let d = 0.9; d < 1.3; d += 0.01) rebordeMaximo = Math.max(rebordeMaximo, T.valorCrater(d));
  assert.ok(rebordeMaximo <= 0.04, `reborde ${rebordeMaximo}`);
});

test('estamparCrateres dibuja la mitad de los cráteres que pide el catálogo (pocos, no cientos de hoyitos)', () => {
  let llamadas = 0;
  const rng = () => { llamadas++; return 0.5; };
  T.estamparCrateres(new Float32Array(512 * 256), 512, 256, 300, rng);
  assert.equal(T.DENSIDAD_CRATERES, 0.5);
  assert.equal(llamadas / 3, 150, `se dibujaron ${llamadas / 3} cráteres de 300`);
});

test('ningún cráter es un hoyito de uno o dos píxeles: el más pequeño ocupa varios', () => {
  const mapa = new Float32Array(512 * 256);
  const valores = [0.5, 0.5, 0];   // centro de la textura y el radio más pequeño posible
  let k = 0;
  T.estamparCrateres(mapa, 512, 256, 2, () => valores[k++ % 3]);
  // El radio mínimo es 512/170 = 3 px; el cráter (con su reborde, 1,3 radios) ocupa unos 48 píxeles.
  let tocados = 0;
  for (const v of mapa) if (v !== 0) tocados++;
  assert.ok(tocados >= 30, `el cráter más pequeño ocupa solo ${tocados} píxeles`);
});

test('relieve alisado: la inclinación media es mínima y ninguna pared pasa de unos 19°', () => {
  for (const a of ASTROS) {
    const n = T.generarNormales(a, 128, 64);
    if (!n) continue;
    let suma = 0, maxima = 0;
    for (let i = 0; i < 128 * 64; i++) {
      const g = Math.hypot(n[i * 4] / 255 * 2 - 1, n[i * 4 + 1] / 255 * 2 - 1);
      suma += g;
      if (g > maxima) maxima = g;
    }
    assert.ok(suma / (128 * 64) < 0.06, `${a.id}: inclinación media ${(suma / (128 * 64)).toFixed(3)}`);
    assert.ok(maxima < 0.36, `${a.id}: la pared más inclinada llega a ${maxima.toFixed(2)}`);
  }
});

// ---------- Ío: pocas manchas, anchas y suaves ----------

test('perfilVolcan: 1 en el centro, 0 en el borde y fuera, y sin escalón ni punta', () => {
  assert.equal(T.perfilVolcan(0), 1);
  assert.equal(T.perfilVolcan(1), 0);
  assert.equal(T.perfilVolcan(3), 0);
  // Continuo, y con pendiente casi nula en el borde (antes era un cono de punta: 1 - d).
  assert.ok(Math.abs(T.perfilVolcan(0.999) - T.perfilVolcan(1.001)) < 1e-5);
  for (let d = 0; d < 1.2; d += 0.005) {
    assert.ok(Math.abs(T.perfilVolcan(d + 0.005) - T.perfilVolcan(d)) < 0.05, `salto en d = ${d.toFixed(3)}`);
  }
  assert.ok(T.perfilVolcan(0.5) < 1 - 0.5 * 0.5, 'más suave que el cono 1 - d');
});

test('estamparVolcanes dibuja menos de la mitad de las manchas que pide el catálogo', () => {
  let llamadas = 0;
  T.estamparVolcanes(new Float32Array(512 * 256), 512, 256, 40, () => { llamadas++; return 0.5; });
  assert.equal(T.DENSIDAD_VOLCANES, 0.4);
  assert.equal(llamadas / 3, 16, `se dibujaron ${llamadas / 3} manchas de 40`);
});

test('ninguna mancha volcánica es un punto de unos pocos píxeles', () => {
  const mapa = new Float32Array(512 * 256);
  const valores = [0.5, 0.5, 0];   // centro de la textura y el radio más pequeño posible
  let k = 0;
  T.estamparVolcanes(mapa, 512, 256, 3, () => valores[k++ % 3]);   // 3 pedidas = 1 dibujada
  // Radio mínimo: 512/90 = 5,7 px, así que ocupa unos 100 píxeles (antes, el radio mínimo era 2: unos 12).
  let tocados = 0;
  for (const v of mapa) if (v > 0) tocados++;
  assert.ok(tocados >= 80, `la mancha más pequeña ocupa solo ${tocados} píxeles`);
});

test('las manchas mezclan con el color vivo menos que antes (0,5 y no 0,9)', () => {
  assert.ok(T.INTENSIDAD_VOLCANES <= 0.55, `intensidad ${T.INTENSIDAD_VOLCANES}`);
});

// Cuenta los puntos brillantes separados de la textura de Ío, y cuántos son diminutos. Con el código anterior
// salían 37 puntos y los 37 diminutos; ahora 8 y 7.
function puntosBrillantes(astro, umbral) {
  const W = 512, H = 256, b = T.generarTextura(astro, W, H);
  const luz = i => b[i * 4] + b[i * 4 + 1] + b[i * 4 + 2];
  const brillante = new Uint8Array(W * H);
  for (let i = 0; i < W * H; i++) if (luz(i) > umbral) brillante[i] = 1;
  const visto = new Uint8Array(W * H), tamanos = [];
  for (let i = 0; i < W * H; i++) {
    if (!brillante[i] || visto[i]) continue;
    let n = 0;
    const pila = [i];
    visto[i] = 1;
    while (pila.length) {
      const p = pila.pop();
      n++;
      const x = p % W, y = (p - x) / W;
      for (const [dx, dy] of [[1, 0], [-1, 0], [0, 1], [0, -1]]) {
        const nx = (x + dx + W) % W, ny = y + dy;
        if (ny < 0 || ny >= H) continue;
        const q = ny * W + nx;
        if (brillante[q] && !visto[q]) { visto[q] = 1; pila.push(q); }
      }
    }
    tamanos.push(n);
  }
  return { total: tamanos.length, diminutos: tamanos.filter(n => n < 60).length };
}

test('Ío no tiene decenas de puntos brillantes diminutos y repetidos (tripofobia)', () => {
  const io = ASTROS.find(a => a.id === 'io');
  const r = puntosBrillantes(io, 480);
  assert.ok(r.total < 15, `${r.total} puntos brillantes`);
  assert.ok(r.diminutos < 12, `${r.diminutos} puntos brillantes diminutos (<60 px)`);
});

test('Ío sigue teniendo carácter: no es una textura lisa de un solo color', () => {
  const io = ASTROS.find(a => a.id === 'io');
  const b = T.generarTextura(io, 256, 128);
  let min = 1e9, max = 0;
  for (let i = 0; i < 256 * 128; i++) {
    const l = b[i * 4] + b[i * 4 + 1] + b[i * 4 + 2];
    if (l < min) min = l;
    if (l > max) max = l;
  }
  assert.ok(max - min > 250, `rango de luminancia ${max - min}`);
});
