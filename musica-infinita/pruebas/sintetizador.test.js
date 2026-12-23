'use strict';

// js/sintetizador.js es de navegador; aquí se carga con un contexto de audio falso
// para comprobar lo que programa en las envolventes de una SoundFont.

const test = require('node:test');
const assert = require('node:assert/strict');
const SF = require('../js/sf2.js');

globalThis.SoundFont = SF;
globalThis.Utilidades = require('../js/utilidades.js');
globalThis.Dsp = require('../js/dsp.js');
// los módulos del sintetizador se cargan antes, en el orden de index.html
for (const m of ['config', 'canales', 'interno', 'sf']) require('../js/sintetizador-' + m + '.js');
require('../js/sintetizador.js');
const { Motor } = globalThis.Sintetizador;

function param() {
  const p = { llamadas: [], value: 0 };
  for (const n of ['setValueAtTime', 'linearRampToValueAtTime', 'setTargetAtTime', 'cancelScheduledValues']) {
    p[n] = (...a) => p.llamadas.push([n, ...a]);
  }
  return p;
}
function nodo() {
  const base = { connect() {}, start() {}, stop() {} };
  // cualquier propiedad que no exista es un AudioParam falso
  return new Proxy(base, { get(o, k) { if (!(k in o)) o[k] = param(); return o[k]; }, set(o, k, v) { o[k] = v; return true; } });
}
function ctxFalso() {
  const gains = [];
  return {
    gains,
    sampleRate: 48000,
    currentTime: 0,
    destination: nodo(),
    createGain() { const g = nodo(); gains.push(g); return g; },
    createDynamicsCompressor: nodo, createConvolver: nodo, createDelay: nodo, createBiquadFilter: nodo,
    createChannelMerger: nodo, createStereoPanner: nodo, createOscillator: nodo,
    createBuffer(c, l, sr) { return { length: l, sampleRate: sr, duration: l / sr, getChannelData: () => new Float32Array(l), copyToChannel() {} }; },
    createBufferSource() { const s = nodo(); s.playbackRate = { value: 1 }; s.loop = false; return s; },
  };
}

function reg(decaimiento) {
  return {
    muestra: 0, inicio: 0, fin: 48000, frecuencia: 48000, relacion: 1, bucle: 0, pan: 0, ganancia: 1, filtroHz: 0, filtroQ: 0,
    env: { retardo: 0, ataque: 0.001, sostenido: 0, decaimiento, sustain: 0.1, liberacion: 0.3 },
  };
}

test('un decaimiento de 0 s baja al nivel de sostén al instante, no lo ignora', () => {
  const ctx = ctxFalso();
  const m = new Motor(ctx);
  m.sf = {};
  const original = SF.regiones;
  const datos = SF.datosMuestra;
  SF.regiones = () => [reg(0)];
  SF.datosMuestra = () => new Float32Array(48000);
  try {
    m.tocarSf({ canal: 0, programa: 0, nota: 60, vel: 100, dur: 1 }, 0, m.canales[0]);
  } finally {
    SF.regiones = original;
    SF.datosMuestra = datos;
  }
  const g = ctx.gains[ctx.gains.length - 1];
  const bajada = g.gain.llamadas.filter((l) => l[0] === 'setTargetAtTime' && Math.abs(l[1] - 0.09) < 1e-9);
  assert.equal(bajada.length, 1, 'debe programar la caída a pico * sustain (0,09)');
  assert.ok(bajada[0][3] > 0 && bajada[0][3] <= 0.01);
});

test('constanteDeCaida', () => {
  const { constanteDeCaida } = globalThis.Sintetizador;
  assert.equal(constanteDeCaida(0), 0.001);
  assert.equal(constanteDeCaida(2), 0.4);
});
