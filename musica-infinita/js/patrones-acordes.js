/*
 * Patrones: el patrón con que se tocan los acordes de cada bloque.
 *
 * Navegador y Node. patrones.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  function patronAcordes(conf, v, a, pc, emitir) {
    const p = conf.programa;
    const vel = 62;
    switch (conf.patron) {
      case 'contratiempo':
        for (let b = 0; b < a.pulsos; b += 1) {
          for (const n of v) emitir('acordes', p, n, a.inicio + b + 0.5, 0.4, vel);
        }
        break;
      case 'pulsos':
        for (let b = 0; b < a.pulsos; b += 1) {
          for (const n of v) emitir('acordes', p, n, a.inicio + b, 0.9, b === 0 ? vel + 6 : vel - 6);
        }
        break;
      case 'perezoso':
        // el acorde se toca un poco tarde, arpegiado hacia arriba
        v.forEach(function (n, i) {
          emitir('acordes', p, n, a.inicio + 0.06 * i + 0.04, a.pulsos - 0.1, vel - 4);
        });
        break;
      case 'arpegio-rapido':
        for (let b = 0, i = 0; b < a.pulsos - 1e-6; b += 0.25, i++) {
          emitir('acordes', p, v[i % v.length] + 12, a.inicio + b, 0.22, vel - 10);
        }
        break;
      case 'bossa':
        // la guitarra de la bossa: golpes en 1, en la y del 2 y en el 4 (en el compás de 4)
        for (const b of [0, 1.5, 3]) {
          if (b >= a.pulsos - 1e-6) continue;
          v.forEach(function (n, i) { emitir('acordes', p, n, a.inicio + b + 0.02 * i, b === 1.5 ? 0.9 : 0.6, b === 0 ? vel : vel - 6); });
        }
        break;
      case 'charleston':
        // el piano del jazz: un golpe en 1 y otro en la y del 2
        for (const b of [0, 1.5]) {
          if (b >= a.pulsos - 1e-6) continue;
          for (const n of v) emitir('acordes', p, n, a.inicio + b, b === 0 ? 1.2 : 0.5, b === 0 ? vel : vel - 8);
        }
        break;
      case 'marcato':
        // el tango marca los cuatro tiempos, cortos y secos
        for (let b = 0; b < a.pulsos - 1e-6; b += 1) {
          for (const n of v) emitir('acordes', p, n, a.inicio + b, 0.45, b % 2 === 0 ? vel + 8 : vel - 2);
        }
        break;
      case 'corcheas-acordes':
        // rock: rasgueo a corcheas, apagado
        for (let b = 0; b < a.pulsos - 1e-6; b += 0.5) {
          for (const n of v) emitir('acordes', p, n - 12, a.inicio + b, 0.42, b % 1 === 0 ? vel + 2 : vel - 8);
        }
        break;
      default: // sostenido
        for (const n of v) emitir('acordes', p, n, a.inicio, a.pulsos, vel - 8);
    }
  }

  const API = {
    patronAcordes: patronAcordes,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.PatronesAcordes = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
