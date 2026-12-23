'use strict';

// tocarSf (sintetizador-sf.js) toca una nota con una SoundFont: elige las regiones, arma el filtro,
// los LFO, el vibrato, las envolventes y el paneo de cada una. Aquí se toca una selección fija de
// notas sobre un AudioContext falso que anota cada nodo, parámetro y conexión, con la SoundFont
// mínima de pruebas (bucles, vibrato, moduladores, estéreo, batería con clase exclusiva), y un hash
// fija el resultado. Si se reordena el código y el hash no cambia, el grafo de audio es el mismo.
// Si cambias a propósito cómo suena una SoundFont, el hash cambia: actualízalo.

const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const audio = require('./ayudas/audio-falso.js');
const minima = require('./ayudas/sf2-minimo.js');

globalThis.SoundFont = require('../js/sf2.js');
globalThis.Utilidades = require('../js/utilidades.js');
globalThis.Dsp = require('../js/dsp.js');
require('../js/sintetizador-interno.js');
require('../js/sintetizador-sf.js');

function motor(registro, ctx, sf) {
  const m = {
    ctx: ctx,
    sf: sf,
    buffers: new Map(),
    buffersSf: new Map(),
    ondas: {},
    voces: [],
    registrar: function (v) {
      registro.push('registrar(inicio=' + v.inicio + ',fin=' + v.fin + ',canal=' + v.canal + ',clase=' + v.clase + ',gain=' + v.gain._id + ',fuentes=' + v.fuentes.map((f) => f._id).join('|') + ')');
      this.voces.push(v);
    },
    apagar: function (v, t, d) {
      registro.push('apagar(' + v.clase + ',' + t + ',' + d + ')');
    },
  };
  return Object.assign(m, globalThis.SintetizadorInterno.metodos, globalThis.SintetizadorSf.metodos);
}

function trazar() {
  const sf = globalThis.SoundFont.leer(minima.crear({ controlado: true }));
  const { ctx, registro } = audio.crear();
  const canal = { entrada: ctx.createGain() };
  const m = motor(registro, ctx, sf);
  // programas 0 a 3 existen en la SoundFont; el 100 no (lo cubre el sintetizador interno)
  for (const programa of [0, 1, 2, 3, 100]) {
    for (const nota of [40, 60, 84]) {
      for (const vel of [30, 110]) {
        for (const dur of [0.2, 2]) {
          registro.push('--- programa ' + programa + ' nota ' + nota + ' vel ' + vel + ' dur ' + dur);
          m.tocarSf({ programa: programa, nota: nota, vel: vel, dur: dur, canal: 0 }, 2, canal);
        }
      }
    }
  }
  // batería (canal 9): el bombo de la SoundFont (con clase exclusiva) dos veces seguidas, y un golpe que no tiene
  for (const [nota, t] of [[36, 5], [36, 5.05], [99, 6], [36, 7]]) {
    registro.push('--- bateria ' + nota + ' en ' + t);
    m.tocarSf({ programa: 0, nota: nota, vel: 100, dur: 0.3, canal: 9 }, t, canal);
  }
  return { registro: registro, voces: m.voces };
}

const hash = (registro) => crypto.createHash('sha256').update(registro.join('\n')).digest('hex').slice(0, 16);

test('el grafo de audio de una SoundFont no cambia (hash de referencia)', () => {
  const a = trazar();
  assert.equal(hash(trazar().registro), hash(a.registro), 'dos pasadas iguales dan el mismo grafo');
  assert.equal(hash(a.registro), '17c5af82d4133796');
});

test('cada nota deja voces, el bombo repetido corta al anterior y lo que falta lo cubre el interno', () => {
  const { registro, voces } = trazar();
  assert.ok(voces.length > 60, 'pocas voces: ' + voces.length);
  assert.ok(registro.some((l) => l.startsWith('apagar(sf')), 'la clase exclusiva del bombo no cortó al golpe anterior');
  const hay = (re) => registro.some((l) => re.test(l));
  assert.ok(hay(/filtro#\d+\.type=lowpass/), 'ninguna región armó su filtro');
  assert.ok(hay(/osc#\d+\.type=triangle/), 'ningún LFO ni vibrato');
  assert.ok(hay(/fuente#\d+\.loop=true/), 'ninguna región con bucle');
  // el programa 100 no está en la SoundFont: suena con el interno (que no pone clase) y deja una voz
  assert.ok(voces.some((v) => v.canal === undefined), 'el interno no cubrió el instrumento que falta');
});
