'use strict';

// Las capas aparte de un astro: los anillos, el mapa de alturas del relieve y la capa de nubes.

const test = require('node:test');
const assert = require('node:assert/strict');
const { T, ASTROS, ANCHO, ALTO, mediaCanal } = require('./ayudas-texturas.js');

test('generarAnillo: alfa entre 0 y 255, con los bordes más transparentes que el centro', () => {
  const anillo = ASTROS.find(a => a.id === 'saturno').textura.anillos;
  const buf = T.generarAnillo(anillo, 256, 1);
  assert.equal(buf.length, 256 * 4);
  const alfa = i => buf[i * 4 + 3];
  for (let i = 0; i < 256; i++) assert.ok(alfa(i) >= 0 && alfa(i) <= 255);
  const bordes = (alfa(0) + alfa(255)) / 2;
  const centro = alfa(128);
  assert.ok(centro > bordes, 'el centro del anillo debe ser más denso que sus bordes');
});

test('generarAnillo respeta la opacidad máxima', () => {
  const anillo = ASTROS.find(a => a.id === 'urano').textura.anillos;
  const buf = T.generarAnillo(anillo, 128, 0.5);
  let max = 0;
  for (let i = 3; i < buf.length; i += 4) if (buf[i] > max) max = buf[i];
  assert.ok(max <= 128, `alfa máximo ${max} con opacidad 0,5`);
});

function luminanciaMedia(buf, filtro) {
  let s = 0, n = 0;
  for (let i = 0; i < buf.length / 4; i++) {
    if (!filtro(i)) continue;
    s += buf[i * 4] + buf[i * 4 + 1] + buf[i * 4 + 2];
    n += 3;
  }
  return n ? s / n : NaN;
}

test('generarRelieve: solo los cuerpos rocosos y helados tienen mapa de alturas', () => {
  for (const a of ASTROS) {
    const r = T.generarRelieve(a, ANCHO, ALTO);
    const debeTener = a.textura.tipo === 'rocoso' || a.textura.tipo === 'hielo';
    assert.equal(r !== null, debeTener, `${a.id} (${a.textura.tipo})`);
    if (r) {
      assert.equal(r.length, ANCHO * ALTO, `${a.id}: tamaño`);
      for (const v of r) assert.ok(v >= 0 && v <= 1, `${a.id}: altura fuera de 0..1`);
    }
  }
});

test('generarRelieve es determinista y los cráteres hunden el terreno', () => {
  const luna = ASTROS.find(a => a.id === 'luna');
  const a = T.generarRelieve(luna, 256, 128), b = T.generarRelieve(luna, 256, 128);
  assert.deepEqual(a, b);
  let hondos = 0;
  for (const v of a) if (v < 0.39) hondos++;   // 0,5 es el nivel medio; por debajo de 0,39 es un cuenco
  const parte = hondos / a.length;
  assert.ok(parte > 0.01 && parte < 0.6, `${(100 * parte).toFixed(2)} % de píxeles hundidos: debería haber cráteres, pero no todo hundido`);
});

test('el relieve y el color ven los mismos cráteres: donde el relieve se hunde, el color es más oscuro', () => {
  const luna = ASTROS.find(a => a.id === 'luna');
  const rel = T.generarRelieve(luna, 256, 128);
  const col = T.generarTextura(luna, 256, 128);
  const dentro = luminanciaMedia(col, i => rel[i] < 0.35);
  const fuera = luminanciaMedia(col, i => rel[i] >= 0.47);
  assert.ok(dentro < fuera, `dentro de cráteres ${dentro.toFixed(0)}, fuera ${fuera.toFixed(0)}`);
});

test('generarCapaNubes: solo la Tierra la trae; RGBA con alfa parcial y cobertura razonable', () => {
  for (const a of ASTROS) {
    assert.equal(T.generarCapaNubes(a, ANCHO, ALTO) !== null, a.id === 'tierra', a.id);
  }
  const tierra = ASTROS.find(a => a.id === 'tierra');
  const capa = T.generarCapaNubes(tierra, 256, 128);
  assert.equal(capa.length, 256 * 128 * 4);
  let tapados = 0, maximo = 0;
  for (let i = 0; i < capa.length; i += 4) {
    assert.deepEqual([capa[i], capa[i + 1], capa[i + 2]], [255, 255, 255], 'las nubes son blancas');
    if (capa[i + 3] > 20) tapados++;
    if (capa[i + 3] > maximo) maximo = capa[i + 3];
  }
  const cobertura = tapados / (capa.length / 4);
  assert.ok(cobertura > 0.1 && cobertura < 0.7, `cobertura ${(100 * cobertura).toFixed(0)} %`);
  assert.ok(maximo <= 217, 'ni las nubes más densas son del todo opacas');
});

test('con capa de nubes propia, el color base de la Tierra ya no lleva nubes pintadas', () => {
  const tierra = ASTROS.find(a => a.id === 'tierra');
  const sinCapa = JSON.parse(JSON.stringify(tierra));
  delete sinCapa.textura.capa_nubes;
  // Solo entre los casquetes (|latitud| < 0,8 de 0 a 1): el hielo de los polos también es blanco.
  const blancos = buf => {
    let n = 0;
    for (let i = 13 * 256 * 4; i < 115 * 256 * 4; i += 4) if (buf[i] > 215 && buf[i + 1] > 215 && buf[i + 2] > 215) n++;
    return n;
  };
  const conCapa = blancos(T.generarTextura(tierra, 256, 128));
  const pintadas = blancos(T.generarTextura(sinCapa, 256, 128));
  assert.ok(pintadas > conCapa * 3, `con nubes pintadas ${pintadas} píxeles blancos, con capa aparte ${conCapa}`);
});

test('la capa de nubes no tiene costura en el meridiano', () => {
  const tierra = ASTROS.find(a => a.id === 'tierra');
  const capa = T.generarCapaNubes(tierra, 256, 128);
  let dif = 0;
  for (let y = 0; y < 128; y++) dif += Math.abs(capa[(y * 256) * 4 + 3] - capa[(y * 256 + 255) * 4 + 3]);
  assert.ok(dif / 128 < 40, `diferencia media de alfa en la costura ${(dif / 128).toFixed(1)}`);
});
