'use strict';

// sintetizador.js se partió en módulos (config, canales, interno y sf). Se cargan como en
// index.html y se comprueba que el Motor conserve todos sus métodos y que la API siga igual.

const test = require('node:test');
const assert = require('node:assert/strict');

globalThis.SoundFont = require('../js/sf2.js');
globalThis.Utilidades = require('../js/utilidades.js');
globalThis.Dsp = require('../js/dsp.js');
for (const m of ['config', 'canales', 'interno', 'sf']) require('../js/sintetizador-' + m + '.js');
require('../js/sintetizador.js');

const METODOS = {
  SintetizadorCanales: ['apagar', 'crearCanal', 'limpiar', 'modoMidi', 'ponerReverb', 'ponerSoundFont', 'ponerTempo', 'ponerVolumen', 'registrar', 'silenciar', 'tocar'],
  SintetizadorInterno: ['bufferInterno', 'bufferRuido', 'onda', 'tocarBateria', 'tocarInterno'],
  SintetizadorSf: ['bufferSf', 'lfo', 'precalentar', 'precargarSf', 'precargarSf', 'tocarSf'],
};

test('cada módulo del sintetizador trae los métodos de su tema', () => {
  for (const [global, nombres] of Object.entries(METODOS)) {
    const esperados = Array.from(new Set(nombres)).sort();
    assert.deepEqual(Object.keys(globalThis[global].metodos).sort(), esperados, global);
  }
});

test('Motor conserva todos sus métodos y la API pública no cambia', () => {
  const S = globalThis.Sintetizador;
  assert.deepEqual(Object.keys(S).sort(), ['CANALES', 'Motor', 'NIVELADOR', 'constanteDeCaida']);
  for (const nombres of Object.values(METODOS)) {
    for (const n of nombres) assert.equal(typeof S.Motor.prototype[n], 'function', n);
  }
  assert.equal(S.constanteDeCaida, globalThis.SintetizadorSf.constanteDeCaida);
  assert.equal(S.CANALES, globalThis.SintetizadorConfig.CANALES);
});
