/*
 * Patrones: el patrón del arpegio de cada bloque.
 *
 * Navegador y Node. patrones.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { cadaPaso } = enNode ? require('./patrones-ritmo.js') : raiz.PatronesRitmo;

  function patronArpegio(conf, v, a, pc, emitir) {
    const p = conf.programa;
    const notas = v.concat(v.map(function (n) { return n + 12; }));
    switch (conf.patron) {
      case 'corcheas':
        cadaPaso(a.pulsos, 0.5, function (b, i) { emitir('arpegio', p, notas[i % notas.length], a.inicio + b, 0.45, 54); });
        break;
      case 'arpa': {
        const sube = notas.concat(notas.slice(1, -1).reverse());
        cadaPaso(a.pulsos, 0.5, function (b, i) { emitir('arpegio', p, sube[i % sube.length], a.inicio + b, 1.2, 56); });
        break;
      }
      case 'alberti': {
        // bajo de Alberti: grave, agudo, medio, agudo
        const lo = v[0];
        const hi = v[v.length - 1];
        const md = v[Math.floor(v.length / 2)];
        const seq = [lo, hi, md, hi];
        cadaPaso(a.pulsos, 0.5, function (b, i) { emitir('arpegio', p, seq[i % 4], a.inicio + b, 0.45, i % 4 === 0 ? 56 : 46); });
        break;
      }
      case 'pulsos-arpegio':
        cadaPaso(a.pulsos, 1, function (b) { emitir('arpegio', p, notas[(b * 2) % notas.length], a.inicio + b, 0.5, 50); });
        break;
      default: // lento
        cadaPaso(a.pulsos, 1, function (b, i) { emitir('arpegio', p, notas[(i * 2 + 1) % notas.length] + 12, a.inicio + b, 1.8, 44); });
    }
  }

  const API = {
    patronArpegio: patronArpegio,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.PatronesArpegio = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
