/*
 * Patrones: el patrón del arpegio de cada bloque.
 *
 * Navegador y Node. patrones.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  function patronArpegio(conf, v, a, pc, emitir) {
    const p = conf.programa;
    const notas = v.concat(v.map(function (n) { return n + 12; }));
    switch (conf.patron) {
      case 'corcheas':
        for (let b = 0, i = 0; b < a.pulsos - 1e-6; b += 0.5, i++) emitir('arpegio', p, notas[i % notas.length], a.inicio + b, 0.45, 54);
        break;
      case 'arpa': {
        const sube = notas.concat(notas.slice(1, -1).reverse());
        for (let b = 0, i = 0; b < a.pulsos - 1e-6; b += 0.5, i++) emitir('arpegio', p, sube[i % sube.length], a.inicio + b, 1.2, 56);
        break;
      }
      case 'alberti': {
        // bajo de Alberti: grave, agudo, medio, agudo
        const lo = v[0];
        const hi = v[v.length - 1];
        const md = v[Math.floor(v.length / 2)];
        const seq = [lo, hi, md, hi];
        for (let b = 0, i = 0; b < a.pulsos - 1e-6; b += 0.5, i++) emitir('arpegio', p, seq[i % 4], a.inicio + b, 0.45, i % 4 === 0 ? 56 : 46);
        break;
      }
      case 'pulsos-arpegio':
        for (let b = 0; b < a.pulsos; b += 1) emitir('arpegio', p, notas[(b * 2) % notas.length], a.inicio + b, 0.5, 50);
        break;
      default: // lento
        for (let b = 0, i = 0; b < a.pulsos - 1e-6; b += 1, i++) emitir('arpegio', p, notas[(i * 2 + 1) % notas.length] + 12, a.inicio + b, 1.8, 44);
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
