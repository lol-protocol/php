/*
 * Patrones con que se tocan los acordes, el bajo y el arpegio de cada bloque.
 *
 * Funciones puras: reciben la configuración del estilo y una función «emitir» para cada nota.
 * Las llama generador.js. Depende de teoria.js.
 *
 * El código vive en patrones-acordes.js, patrones-bajo.js y patrones-arpegio.js; este archivo junta sus piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const patronesAcordes = enNode ? require('./patrones-acordes.js') : raiz.PatronesAcordes;
  const patronesBajo = enNode ? require('./patrones-bajo.js') : raiz.PatronesBajo;
  const patronesArpegio = enNode ? require('./patrones-arpegio.js') : raiz.PatronesArpegio;

  const API = {
    patronAcordes: patronesAcordes.patronAcordes,
    patronBajo: patronesBajo.patronBajo,
    patronArpegio: patronesArpegio.patronArpegio,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Patrones = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
