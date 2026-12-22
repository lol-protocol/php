/*
 * Análisis de una canción MIDI: su tonalidad, su melodía en grados de la escala, sus
 * frases y su progresión de acordes. Es lo que el generador aprende y lo que cita.
 *
 * Funciones puras (navegador y Node). Necesita teoria.js (en el navegador, cargado antes;
 * en Node, con require).
 *
 * El código vive en analisis-notas.js, analisis-pistas.js, analisis-cancion.js y analisis-frases.js; este archivo
 * junta sus piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const analisisNotas = enNode ? require('./analisis-notas.js') : raiz.AnalisisNotas;
  const analisisPistas = enNode ? require('./analisis-pistas.js') : raiz.AnalisisPistas;
  const analisisCancion = enNode ? require('./analisis-cancion.js') : raiz.AnalisisCancion;
  const analisisFrases = enNode ? require('./analisis-frases.js') : raiz.AnalisisFrases;

  const API = {
    analizar: analisisCancion.analizar,
    candidatas: analisisPistas.candidatas,
    describir: analisisPistas.describir,
    TODAS: analisisPistas.TODAS,
    acordeEn: analisisFrases.acordeEn,
    cuantizarDuracion: analisisNotas.cuantizarDuracion,
    cuantizarInicio: analisisNotas.cuantizarInicio,
    lineaSuperior: analisisNotas.lineaSuperior,
    segmentarFrases: analisisFrases.segmentarFrases,
    extraerAcordes: analisisFrases.extraerAcordes,
    DURACIONES: analisisNotas.DURACIONES,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Analisis = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
