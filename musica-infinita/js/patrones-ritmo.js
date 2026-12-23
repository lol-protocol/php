/*
 * Patrones: el pulso que comparten el bajo, los acordes y el arpegio.
 *
 * Navegador y Node. patrones.js junta todas las piezas.
 */
(function (raiz) {
  'use strict';

  /** Llama a tocar(pulso, i) cada `paso` pulsos mientras dure el acorde (de 0 a `pulsos`, sin incluirlo). */
  function cadaPaso(pulsos, paso, tocar) {
    for (let b = 0, i = 0; b < pulsos - 1e-6; b += paso, i++) tocar(b, i);
  }

  const API = {
    cadaPaso: cadaPaso,
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.PatronesRitmo = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
