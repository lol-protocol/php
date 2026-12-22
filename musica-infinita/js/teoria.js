/*
 * Teoría musical mínima: escalas, grados, tonalidad y acordes.
 *
 * Funciones puras (navegador y Node). Las alturas son números MIDI (60 = do central),
 * las clases de altura van de 0 (do) a 11 (si).
 *
 * La melodía se guarda en grados de la escala y no en semitonos: así una frase de una
 * canción en mi menor se puede citar en re mayor o en la menor y sigue sonando a sí misma,
 * ajustada a la escala de destino.
 *
 * El código vive en teoria-escalas.js y teoria-acordes.js; este archivo junta sus piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const teoriaEscalas = enNode ? require('./teoria-escalas.js') : raiz.TeoriaEscalas;
  const teoriaAcordes = enNode ? require('./teoria-acordes.js') : raiz.TeoriaAcordes;

  const API = {
    NOMBRES: teoriaEscalas.NOMBRES,
    ESCALAS: teoriaEscalas.ESCALAS,
    TIPOS_ACORDE: teoriaAcordes.TIPOS_ACORDE,
    mod: teoriaEscalas.mod,
    nombreNota: teoriaEscalas.nombreNota,
    nombreTonalidad: teoriaEscalas.nombreTonalidad,
    histograma: teoriaEscalas.histograma,
    detectarTonalidad: teoriaEscalas.detectarTonalidad,
    escala: teoriaEscalas.escala,
    gradoDe: teoriaEscalas.gradoDe,
    notaDeGrado: teoriaEscalas.notaDeGrado,
    detectarAcorde: teoriaAcordes.detectarAcorde,
    notasAcorde: teoriaAcordes.notasAcorde,
    acordeDiatonico: teoriaAcordes.acordeDiatonico,
    nombreAcorde: teoriaAcordes.nombreAcorde,
    romano: teoriaAcordes.romano,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Teoria = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
