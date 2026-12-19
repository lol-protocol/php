/*
 * SoundFont: Tabla de generadores de SoundFont y valores por omisión.
 *
 * Navegador y Node. sf2.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  const G = {
    startAddrsOffset: 0,
    endAddrsOffset: 1,
    startloopAddrsOffset: 2,
    endloopAddrsOffset: 3,
    startAddrsCoarseOffset: 4,
    modLfoToPitch: 5,
    vibLfoToPitch: 6,
    modEnvToPitch: 7,
    initialFilterFc: 8,
    initialFilterQ: 9,
    modLfoToFilterFc: 10,
    modEnvToFilterFc: 11,
    endAddrsCoarseOffset: 12,
    modLfoToVolume: 13,
    chorusEffectsSend: 15,
    reverbEffectsSend: 16,
    pan: 17,
    delayModLFO: 21,
    freqModLFO: 22,
    delayVibLFO: 23,
    freqVibLFO: 24,
    delayModEnv: 25,
    attackModEnv: 26,
    holdModEnv: 27,
    decayModEnv: 28,
    sustainModEnv: 29,
    releaseModEnv: 30,
    keynumToModEnvHold: 31,
    keynumToModEnvDecay: 32,
    delayVolEnv: 33,
    attackVolEnv: 34,
    holdVolEnv: 35,
    decayVolEnv: 36,
    sustainVolEnv: 37,
    releaseVolEnv: 38,
    keynumToVolEnvHold: 39,
    keynumToVolEnvDecay: 40,
    instrument: 41,
    keyRange: 43,
    velRange: 44,
    startloopAddrsCoarseOffset: 45,
    keynum: 46,
    velocity: 47,
    initialAttenuation: 48,
    endloopAddrsCoarseOffset: 50,
    coarseTune: 51,
    fineTune: 52,
    sampleID: 53,
    sampleModes: 54,
    scaleTuning: 56,
    exclusiveClass: 57,
    overridingRootKey: 58,
  };

  const N_GEN = 61;

  // Tipos de muestra (shdr.tipo)
  const MUESTRA_DERECHA = 2;

  const MUESTRA_IZQUIERDA = 4;

  const MUESTRA_ROM = 0x8000;

  const MUESTRA_OGG = 0x10;

  // Valores por omisión de la norma (SoundFont 2.04, sección 8.1.3).
  function porOmision() {
    const g = new Int32Array(N_GEN);
    g[G.initialFilterFc] = 13500;
    for (const op of [G.delayModLFO, G.delayVibLFO, G.delayModEnv, G.attackModEnv, G.holdModEnv, G.decayModEnv, G.releaseModEnv, G.delayVolEnv, G.attackVolEnv, G.holdVolEnv, G.decayVolEnv, G.releaseVolEnv]) g[op] = -12000;
    g[G.scaleTuning] = 100;
    g[G.overridingRootKey] = -1;
    g[G.keynum] = -1;
    g[G.velocity] = -1;
    return g;
  }

  // Generadores que no se suman entre preset e instrumento.
  const NO_ADITIVOS = new Set([G.startAddrsOffset, G.endAddrsOffset, G.startloopAddrsOffset, G.endloopAddrsOffset, G.startAddrsCoarseOffset, G.endAddrsCoarseOffset, G.startloopAddrsCoarseOffset, G.endloopAddrsCoarseOffset, G.instrument, G.keyRange, G.velRange, G.keynum, G.velocity, G.sampleID, G.sampleModes, G.exclusiveClass, G.overridingRootKey]);

  const API = {
    G: G,
    N_GEN: N_GEN,
    MUESTRA_ROM: MUESTRA_ROM,
    MUESTRA_OGG: MUESTRA_OGG,
    porOmision: porOmision,
    NO_ADITIVOS: NO_ADITIVOS,
    MUESTRA_DERECHA: MUESTRA_DERECHA,
    MUESTRA_IZQUIERDA: MUESTRA_IZQUIERDA,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Sf2Generadores = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
