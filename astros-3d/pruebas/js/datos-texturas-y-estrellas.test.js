'use strict';

// Las texturas del catálogo (tipo, colores, parámetros, manchas y anillos) y los datos de las estrellas.

const test = require('node:test');
const assert = require('node:assert/strict');
const { DATOS, ASTROS, HEX, TIPOS_TEXTURA } = require('./ayudas-datos.js');

test('cada astro trae una textura con tipo válido y colores hexadecimales', () => {
  for (const a of ASTROS) {
    const tx = a.textura;
    assert.ok(TIPOS_TEXTURA.has(tx.tipo), `${a.id}: tipo ${tx.tipo}`);
    for (const c of [...(tx.colores || []), ...(tx.oceano || []), ...(tx.tierra || [])]) {
      assert.match(c, HEX, `${a.id}: color ${c}`);
    }
    for (const c of [tx.halo, tx.hielo, tx.nubes, tx.casquetes, tx.lineas]) {
      if (c !== undefined) assert.match(c, HEX, `${a.id}: color ${c}`);
    }
  }
});

// Parámetros que exige cada tipo de textura y los que se admiten en total. Un astro al que le falte
// uno dibujaría mal o rompería el visor; uno desconocido suele ser un nombre mal escrito.
const EXIGE = {
  rocoso: ['colores'],
  bandas: ['colores', 'bandas', 'contraste'],
  nubes: ['colores'],
  tierra: ['oceano', 'tierra', 'hielo', 'nubes'],
  volcanico: ['colores'],
  hielo: ['colores'],
  estrella: ['color', 'granulos', 'escala']
};
const ADMITIDOS = new Set([
  'tipo', 'colores', 'oceano', 'tierra', 'hielo', 'nubes', 'bandas', 'bandas_amplitud',
  'contraste', 'deformacion', 'grano', 'mancha', 'halo', 'anillos', 'craters', 'escala',
  'maria', 'casquetes', 'lineas', 'dicotomia', 'volcanes', 'granulos', 'color', 'relieve', 'capa_nubes'
]);

test('cada tipo de textura trae los parámetros que necesita y ninguno desconocido', () => {
  for (const a of ASTROS) {
    const tx = a.textura;
    for (const k of EXIGE[tx.tipo]) assert.notEqual(tx[k], undefined, `${a.id} (${tx.tipo}): falta ${k}`);
    for (const k of Object.keys(tx)) assert.ok(ADMITIDOS.has(k), `${a.id}: parámetro de textura desconocido «${k}»`);
  }
});

test('las texturas volcánicas traen los cinco colores que usa su dibujo', () => {
  for (const a of ASTROS.filter(x => x.textura.tipo === 'volcanico')) {
    assert.ok(a.textura.colores.length >= 5, `${a.id}: necesita 5 colores`);
  }
});

test('las paletas que se interpolan tienen al menos dos colores', () => {
  for (const a of ASTROS.filter(x => x.categoria !== 'sol')) {
    const tx = a.textura;
    if (tx.tipo === 'tierra') {
      assert.ok(tx.oceano.length >= 2 && tx.tierra.length >= 2, `${a.id}: paletas de tierra`);
    } else {
      assert.ok(tx.colores.length >= 2, `${a.id}: paleta`);
    }
  }
});

test('las manchas tienen latitud y longitud dentro de rango', () => {
  for (const a of ASTROS) {
    const m = a.textura.mancha;
    if (!m) continue;
    assert.ok(m.lat >= -90 && m.lat <= 90, `${a.id}: lat`);
    assert.ok(m.lon >= -360 && m.lon <= 360, `${a.id}: lon`);
    assert.ok(m.rx > 0 && m.ry > 0, `${a.id}: radios de la mancha`);
  }
});

test('los anillos tienen interior menor que exterior, en radios del planeta', () => {
  for (const a of ASTROS) {
    const an = a.textura.anillos;
    if (!an) continue;
    assert.ok(an.interior > 1 && an.exterior > an.interior, `${a.id}: anillos`);
    assert.ok(an.colores.length >= 2, `${a.id}: colores de anillo`);
  }
});

test('los anillos aparecen solo en los planetas que los tienen', () => {
  const con = ASTROS.filter(a => a.anillos === true).map(a => a.id).sort();
  assert.deepEqual(con, ['jupiter', 'neptuno', 'saturno', 'urano']);
  for (const a of ASTROS.filter(x => x.categoria === 'planeta')) {
    assert.equal(!!a.textura.anillos, a.anillos, `${a.id}: anillos en datos y textura`);
  }
});

test('cada estrella trae constelación; el signo zodiacal solo las seis de constelaciones zodiacales', () => {
  const soles = ASTROS.filter(a => a.categoria === 'sol' && a.id !== 'sol');
  for (const a of soles) assert.ok(a.constelacion, `${a.id}: constelación`);
  const conSigno = soles.filter(a => a.signo).map(a => `${a.id}:${a.signo}`).sort();
  assert.deepEqual(conSigno, [
    'aldebaran:Tauro', 'antares:Escorpio', 'hamal:Aries', 'polux:Géminis', 'regulus:Leo', 'spica:Virgo'
  ]);
});

test('cada estrella tiene un color propio y distinto de las demás', () => {
  const colores = ASTROS.filter(a => a.categoria === 'sol').map(a => a.textura.color);
  for (const c of colores) assert.match(c, HEX);
  assert.equal(new Set(colores).size, colores.length, 'hay colores repetidos entre estrellas');
});

test('el color de cada estrella respeta su familia: las calientes son azuladas y las frías, rojizas', () => {
  for (const a of ASTROS.filter(x => x.categoria === 'sol')) {
    const [r, , b] = [1, 3, 5].map(i => parseInt(a.textura.color.slice(i, i + 2), 16));
    if (a.temperatura_superficial_k >= 10000) assert.ok(b >= r, `${a.id}: debería ser azulada`);
    if (a.temperatura_superficial_k <= 4600) assert.ok(r - b >= 50, `${a.id}: debería ser rojiza o anaranjada`);
  }
});

test('la edad de una estrella es positiva o no consta (null)', () => {
  for (const a of ASTROS.filter(x => x.categoria === 'sol')) {
    const e = a.edad_aprox_mil_millones_anios;
    assert.ok(e === null || e > 0, `${a.id}: edad`);
  }
});

test('la incertidumbre de radio solo toma los tres valores previstos', () => {
  for (const a of ASTROS.filter(x => x.categoria === 'sol')) {
    assert.ok(['baja', 'media', 'alta'].includes(a.incertidumbre_radio), `${a.id}`);
  }
});
