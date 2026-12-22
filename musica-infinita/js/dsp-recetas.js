/*
 * DSP: frecuencia de una nota y receta de cada programa GM (qué instrumento propio lo toca).
 *
 * Navegador y Node. dsp.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  function frecuencia(nota) {
    return 440 * Math.pow(2, (nota - 69) / 12);
  }

  function receta(programa) {
    const p = programa | 0;
    if (p <= 3) return 'piano';
    if (p <= 5) return 'epiano';
    if (p <= 7) return 'clave';
    if (p === 11) return 'vibrafono';
    if (p === 12 || p === 13) return 'marimba';
    if (p <= 15) return 'campana';
    if (p <= 23) return 'organo';
    if (p <= 31) return 'guitarra';
    if (p <= 37) return 'bajo';
    if (p <= 39) return 'bajoSinte';
    if (p === 45) return 'pizzicato';
    if (p === 46) return 'arpa';
    if (p === 47) return 'bajo';
    if (p <= 51) return 'cuerdas';
    if (p <= 54) return 'coro';
    if (p <= 63) return 'metal';
    if (p <= 71) return 'cana';
    if (p <= 79) return 'flauta';
    if (p === 80) return 'cuadrada';
    if (p <= 87) return 'sierra';
    return 'pad';
  }

  const PRERENDER = new Set(['piano', 'epiano', 'clave', 'vibrafono', 'marimba', 'campana', 'guitarra', 'bajo', 'pizzicato', 'arpa']);

  const API = {
    frecuencia: frecuencia,
    receta: receta,
    PRERENDER: PRERENDER,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.DspRecetas = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
