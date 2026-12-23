/*
 * Patrones: el patrón del bajo de cada bloque.
 *
 * Navegador y Node. patrones.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { cadaPaso } = enNode ? require('./patrones-ritmo.js') : raiz.PatronesRitmo;
  const T = enNode ? require('./teoria.js') : raiz.Teoria;

  function patronBajo(conf, raizPc, pcs, a, pc, emitir) {
    const p = conf.programa;
    const r = 36 + raizPc; // do2..si2
    const quinta = r + 7;
    const quintaBaja = quinta > 52 ? quinta - 12 : quinta; // que no suba de mi3
    switch (conf.patron) {
      case 'raiz-quinta':
        cadaPaso(a.pulsos, 2, function (b) { emitir('bajo', p, b % 4 === 0 ? r : quintaBaja, a.inicio + b, Math.min(1.8, a.pulsos - b), 92); });
        break;
      case 'corcheas':
        cadaPaso(a.pulsos, 0.5, function (b) { emitir('bajo', p, b % 2 === 1.5 ? r + 12 : r, a.inicio + b, 0.45, b % 1 === 0 ? 92 : 76); });
        break;
      case 'blancas':
        cadaPaso(a.pulsos, pc === 3 ? 3 : 2, function (b) { emitir('bajo', p, b === 0 ? r : quinta - 12 >= 28 ? quinta - 12 : quinta, a.inicio + b, Math.min(pc === 3 ? 3 : 2, a.pulsos - b), 80); });
        break;
      case 'redonda-alta':
        emitir('bajo', p, r + 24, a.inicio, a.pulsos, 70);
        break;
      case 'caminante': {
        // bajo caminante: un tiempo por nota, subiendo y bajando por las notas del acorde
        const tonos = pcs.map(function (x) { return r + T.mod(x - raizPc, 12); }).sort(function (x, y) { return x - y; });
        const orden = [0, 1, 2, 1];
        cadaPaso(a.pulsos, 1, function (b, i) {
          let nota = tonos[orden[i % 4] % tonos.length];
          if (nota > 52) nota -= 12;
          emitir('bajo', p, nota, a.inicio + b, 0.92, b % 2 === 0 ? 86 : 74);
        });
        break;
      }
      case 'bossa': {
        [[0, r, 1.4], [1.5, quintaBaja, 0.5], [2, r, 1.4], [3.5, quintaBaja, 0.5]].forEach(function (x) {
          if (x[0] < a.pulsos - 1e-6) emitir('bajo', p, x[1], a.inicio + x[0], Math.min(x[2], a.pulsos - x[0]), x[0] % 1 === 0 ? 82 : 70);
        });
        break;
      }
      case 'marcato':
        cadaPaso(a.pulsos, 1, function (b, i) { emitir('bajo', p, i % 2 === 0 ? r : quintaBaja, a.inicio + b, 0.6, i % 2 === 0 ? 94 : 80); });
        break;
      case 'boogie': {
        // boogie-woogie: raíz, tercera, quinta, sexta, séptima menor y de vuelta, a corcheas
        const subida = [0, 4, 7, 9, 10, 9, 7, 4];
        cadaPaso(a.pulsos, 0.5, function (b, i) {
          let nota = r + subida[i % 8];
          if (nota > 54) nota -= 12;
          emitir('bajo', p, nota, a.inicio + b, 0.45, b % 1 === 0 ? 90 : 76);
        });
        break;
      }
      default: // redonda
        emitir('bajo', p, r, a.inicio, a.pulsos, 84);
    }
  }

  const API = {
    patronBajo: patronBajo,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.PatronesBajo = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
