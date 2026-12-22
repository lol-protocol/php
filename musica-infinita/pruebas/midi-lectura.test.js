'use strict';

// El lector de MIDI (midi-lectura.js) se prueba contra sí mismo: se lee un conjunto fijo de archivos
// (las siete melodías de ejemplo, una envuelta en RIFF y 400 variantes dañadas a propósito, siempre
// las mismas) y un hash resume lo que sale de cada una: el MIDI leído entero (notas, tempos,
// compases, programas, duración y la conversión de ticks a segundos) o el mensaje del error. Si se
// reordena el código del lector y el hash no cambia, lo que lee y lo que rechaza sigue siendo
// exactamente lo mismo. Si cambias a propósito qué lee o qué mensaje da, el hash cambia: actualízalo.

const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const M = require('../js/midi.js');
const E = require('../js/ejemplos.js');
const R = require('./ayudas/mutaciones.js');

const EJEMPLOS = E.EJEMPLOS.map((e) => Uint8Array.from(E.aMidi(e)));

// Un MIDI dentro de un contenedor RIFF (RMID), como los de algunos .mid antiguos.
function envuelto(smf) {
  const b = Buffer.alloc(20 + smf.length + (smf.length & 1));
  b.write('RIFF', 0, 'latin1');
  b.writeUInt32LE(b.length - 8, 4);
  b.write('RMID', 8, 'latin1');
  b.write('data', 12, 'latin1');
  b.writeUInt32LE(smf.length, 16);
  Buffer.from(smf).copy(b, 20);
  return Uint8Array.from(b);
}

const TICKS = [0, 1, 480, 5000, 100000, 3000000];

function resumen(midi) {
  return JSON.stringify(Object.assign({}, midi, { aSegundos: TICKS.map((t) => midi.aSegundos(t)) }));
}

function leer(bytes) {
  try {
    return { ok: true, texto: resumen(M.leer(bytes)) };
  } catch (e) {
    return { ok: false, texto: e.constructor.name + ': ' + e.message };
  }
}

function casos() {
  const out = EJEMPLOS.map((b, i) => ['ejemplo ' + i, b]);
  out.push(['RIFF', envuelto(EJEMPLOS[0])]);
  const r = R.azar(5252);
  for (let i = 0; i < 400; i++) out.push(['variante ' + i, R.mutar(EJEMPLOS[i % EJEMPLOS.length], r, i % 10)]);
  return out;
}

test('el lector de MIDI lee y rechaza exactamente lo mismo (hash de referencia)', () => {
  const h = crypto.createHash('sha256');
  let leidos = 0;
  let rotos = 0;
  for (const [nombre, bytes] of casos()) {
    const res = leer(bytes);
    if (res.ok) leidos++;
    else rotos++;
    h.update(nombre + '\n' + res.texto + '\n');
  }
  assert.ok(leidos >= 100 && rotos >= 50, 'el conjunto mezcla archivos que se leen y que no (' + leidos + ' y ' + rotos + ')');
  assert.equal(h.digest('hex').slice(0, 16), 'cd4f0c405b70cd73');
});

test('un MIDI envuelto en RIFF se lee igual que sin envolver', () => {
  const a = M.leer(EJEMPLOS[0]);
  const b = M.leer(envuelto(EJEMPLOS[0]));
  assert.deepEqual(b.notas, a.notas);
  assert.equal(b.formato, a.formato);
});
