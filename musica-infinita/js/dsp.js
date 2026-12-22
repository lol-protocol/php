/*
 * Procesamiento de señal de los instrumentos propios: filtros, síntesis aditiva,
 * Karplus-Strong, las recetas de cada instrumento y de la batería, y la respuesta al
 * impulso de la reverberación. Funciones puras (navegador y Node): no tocan Web Audio,
 * salvo `impulso`, que recibe un contexto para crear su AudioBuffer.
 *
 * Las usa sintetizador.js, que es el que las toca; aquí solo se calculan.
 *
 * El código vive en dsp-recetas.js, dsp-sintesis.js, dsp-instrumentos.js y dsp-impulso.js; este archivo
 * junta sus piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const dspRecetas = enNode ? require('./dsp-recetas.js') : raiz.DspRecetas;
  const dspSintesis = enNode ? require('./dsp-sintesis.js') : raiz.DspSintesis;
  const dspInstrumentos = enNode ? require('./dsp-instrumentos.js') : raiz.DspInstrumentos;
  const dspImpulso = enNode ? require('./dsp-impulso.js') : raiz.DspImpulso;

  const API = {
    frecuencia: dspRecetas.frecuencia,
    receta: dspRecetas.receta,
    PRERENDER: dspRecetas.PRERENDER,
    biquad: dspSintesis.biquad,
    normalizar: dspSintesis.normalizar,
    ruido: dspSintesis.ruido,
    aditivo: dspSintesis.aditivo,
    karplus: dspSintesis.karplus,
    renderizar: dspInstrumentos.renderizar,
    renderizarBateria: dspInstrumentos.renderizarBateria,
    impulso: dspImpulso.impulso,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Dsp = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
