'use strict';

// Los instrumentos propios del sintetizador (sintetizador-interno.js) arman un grafo de Web Audio por
// nota. Aquí se toca cada timbre y la batería sobre un AudioContext falso que anota cada nodo, cada
// parámetro y cada conexión, y se fija el resultado con un hash: si se reordena el código y el
// grafo sale igual, el sonido no cambió. Si cambias a propósito cómo suena un instrumento, el hash
// cambia: actualízalo (y súbele la `VERSION` al generador solo si cambia lo que se compone, no esto).

const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const audio = require('./ayudas/audio-falso.js');

globalThis.Utilidades = require('../js/utilidades.js');
globalThis.Dsp = require('../js/dsp.js');
require('../js/sintetizador-interno.js');
const { receta } = globalThis.Dsp;

// Un programa GM por cada receta de instrumento, más los que comparten receta con otro rango.
const PROGRAMAS = [0, 4, 6, 11, 12, 14, 16, 24, 33, 38, 45, 46, 48, 52, 56, 64, 72, 80, 81, 88];
const NOTAS_BATERIA = [35, 36, 38, 40, 41, 42, 44, 46, 49, 50, 99];

function motor(registro, ctx) {
  const m = {
    ctx: ctx,
    buffers: new Map(),
    ondas: {},
    voces: [],
    registrar: function (v) {
      registro.push('registrar(inicio=' + v.inicio + ',fin=' + v.fin + ',clase=' + v.clase + ',gain=' + v.gain._id + ',fuentes=' + v.fuentes.map((f) => f._id).join('|') + ')');
      this.voces.push(v);
    },
    apagar: function (v, t, d) {
      registro.push('apagar(' + v.clase + ',' + t + ',' + d + ')');
    },
  };
  return Object.assign(m, globalThis.SintetizadorInterno.metodos);
}

function trazar() {
  const { ctx, registro } = audio.crear();
  const canal = { entrada: ctx.createGain() };
  const m = motor(registro, ctx);
  for (const programa of PROGRAMAS) {
    for (const nota of [48, 72]) {
      for (const vel of [40, 110]) {
        for (const dur of [0.3, 2]) {
          registro.push('--- programa ' + programa + ' (' + receta(programa) + ') nota ' + nota + ' vel ' + vel + ' dur ' + dur);
          m.tocarInterno({ programa: programa, nota: nota, vel: vel, dur: dur }, 1.5, canal);
        }
      }
    }
  }
  for (const nota of NOTAS_BATERIA) {
    registro.push('--- bateria ' + nota);
    m.tocarBateria({ nota: nota, vel: 100, dur: 0.1 }, 3, canal);
  }
  return { registro: registro, voces: m.voces };
}

const hash = (registro) => crypto.createHash('sha256').update(registro.join('\n')).digest('hex').slice(0, 16);

test('el grafo de audio de los instrumentos propios no cambia (hash de referencia)', () => {
  const a = trazar();
  assert.equal(hash(trazar().registro), hash(a.registro), 'dos pasadas iguales dan el mismo grafo');
  assert.equal(hash(a.registro), '20b0b50314fce0c7');
});

test('cada instrumento propio deja una voz y todas sus fuentes suenan y se paran', () => {
  const { registro, voces } = trazar();
  const internas = PROGRAMAS.length * 8;
  assert.equal(voces.length, internas + NOTAS_BATERIA.length);
  const hizo = (f, accion) => registro.some((l) => l.startsWith(f._id + '.' + accion + '('));
  voces.forEach((v, i) => {
    assert.ok(v.fuentes.length >= 1);
    assert.ok(v.fin > v.inicio, 'una voz termina después de empezar');
    for (const f of v.fuentes) {
      assert.ok(hizo(f, 'start'), f._id + ' sin start');
      // los golpes de batería son muestras cortas y terminan solas; los instrumentos se paran
      if (i < internas) assert.ok(hizo(f, 'stop'), f._id + ' sin stop');
    }
  });
  assert.equal(new Set(PROGRAMAS.map(receta)).size, 20, 'los programas elegidos cubren las 20 recetas');
});

test('el charles cerrado corta al abierto', () => {
  const { ctx, registro } = audio.crear();
  const canal = { entrada: ctx.createGain() };
  const m = motor(registro, ctx);
  m.tocarBateria({ nota: 46, vel: 100, dur: 0.1 }, 1, canal);
  m.tocarBateria({ nota: 42, vel: 100, dur: 0.1 }, 1.1, canal);
  assert.ok(registro.some((l) => l === 'apagar(charles,1.1,0.02)'));
  assert.equal(m.voces[0].clase, 'charles');
  assert.equal(m.voces[1].clase, null);
});
