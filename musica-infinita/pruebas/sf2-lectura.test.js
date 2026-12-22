'use strict';

// El lector de SoundFont (sf2-lectura.js) se prueba contra sí mismo: se lee un conjunto fijo de
// archivos (tres SoundFont válidas y 300 variantes dañadas a propósito, siempre las mismas) y un hash
// resume lo que sale de cada una: la SoundFont completa o el mensaje del error. Si se reordena el
// código del lector y el hash no cambia, lo que lee y lo que rechaza sigue siendo exactamente lo
// mismo. Si cambias a propósito qué lee o qué mensaje da, el hash cambia: actualízalo.

const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const SF = require('../js/sf2.js');
const minima = require('./ayudas/sf2-minimo.js');
const R = require('./ayudas/mutaciones.js');

const OGG = [Buffer.from('OggS fake 1'), Buffer.from('OggS fake 22'), Buffer.from('OggS fake 333')];
const BASES = [minima.crear(), minima.crear({ controlado: true }), minima.crear({ ogg: OGG })];

const suma = (a) => (a ? a.length + ':' + Array.prototype.reduce.call(a, (s, v, i) => (s + v * ((i % 251) + 1)) % 4294967291, 0) : null);

// Todo lo que el lector devuelve, en un texto estable (los Map y los arreglos de bytes se aplanan).
function resumen(sf) {
  return JSON.stringify({
    info: sf.info,
    esSf3: sf.esSf3,
    muestras: sf.muestras,
    datos16: suma(sf.datos16),
    datos24: suma(sf.datos24),
    crudo: suma(sf.crudo),
    presets: Array.from(sf.presets.entries()).map(([clave, p]) => [clave, p.nombre, p.banco, p.programa, p.regiones.map((r) => [r.teclas, r.vel, Array.from(r.gens), r.muestra, r.mods, r.modsPreset])]),
  }, (k, v) => (k === 'destMod' ? (v ? { src: v.src, dest: v.dest } : null) : v));
}

function leer(bytes) {
  try {
    return { ok: true, texto: resumen(SF.leer(bytes)) };
  } catch (e) {
    return { ok: false, texto: e.constructor.name + ': ' + e.message };
  }
}

function casos() {
  const out = BASES.map((b, i) => ['válida ' + i, b]);
  const r = R.azar(4141);
  for (let i = 0; i < 300; i++) out.push(['variante ' + i, R.mutar(BASES[i % BASES.length], r, i % 10)]);
  return out;
}

test('el lector de SoundFont lee y rechaza exactamente lo mismo (hash de referencia)', () => {
  const h = crypto.createHash('sha256');
  let leidas = 0;
  let rotas = 0;
  for (const [nombre, bytes] of casos()) {
    const res = leer(bytes);
    if (res.ok) leidas++;
    else rotas++;
    h.update(nombre + '\n' + res.texto + '\n');
  }
  assert.ok(leidas >= 100 && rotas >= 100, 'el conjunto mezcla archivos que se leen y que no (' + leidas + ' y ' + rotas + ')');
  assert.equal(h.digest('hex').slice(0, 16), '0398228492578566');
});

test('las tres SoundFont válidas traen sus presets, sus regiones y sus muestras', () => {
  const [a, b, c] = BASES.map((x) => SF.leer(x));
  assert.deepEqual(Array.from(a.presets.keys()), ['0:0', '128:0', '0:1', '0:2']);
  assert.ok(b.presets.has('0:3'));
  assert.equal(a.esSf3, false);
  assert.equal(c.esSf3, true);
  assert.ok(a.datos16 && !a.crudo);
  assert.ok(c.crudo && !c.datos16);
  assert.equal(a.presets.get('0:0').regiones.length, 2);
});
