/*
 * Patrones con que se tocan los acordes, el bajo y el arpegio de cada bloque.
 *
 * Funciones puras: reciben la configuración del estilo y una función «emitir» para cada nota.
 * Las llama generador.js. Depende de teoria.js.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const T = enNode ? require('./teoria.js') : raiz.Teoria;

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

  function patronBajo(conf, raizPc, pcs, a, pc, emitir) {
    const p = conf.programa;
    const r = 36 + raizPc; // do2..si2
    const quinta = r + 7;
    switch (conf.patron) {
      case 'raiz-quinta':
        for (let b = 0; b < a.pulsos; b += 2) emitir('bajo', p, b % 4 === 0 ? r : quinta > 52 ? quinta - 12 : quinta, a.inicio + b, Math.min(1.8, a.pulsos - b), 92);
        break;
      case 'corcheas':
        for (let b = 0; b < a.pulsos - 1e-6; b += 0.5) emitir('bajo', p, b % 2 === 1.5 ? r + 12 : r, a.inicio + b, 0.45, b % 1 === 0 ? 92 : 76);
        break;
      case 'blancas':
        for (let b = 0; b < a.pulsos; b += pc === 3 ? 3 : 2) emitir('bajo', p, b === 0 ? r : quinta - 12 >= 28 ? quinta - 12 : quinta, a.inicio + b, Math.min(pc === 3 ? 3 : 2, a.pulsos - b), 80);
        break;
      case 'redonda-alta':
        emitir('bajo', p, r + 24, a.inicio, a.pulsos, 70);
        break;
      case 'caminante': {
        // bajo caminante: un tiempo por nota, subiendo y bajando por las notas del acorde
        const tonos = pcs.map(function (x) { return r + T.mod(x - raizPc, 12); }).sort(function (x, y) { return x - y; });
        const orden = [0, 1, 2, 1];
        for (let b = 0, i = 0; b < a.pulsos - 1e-6; b += 1, i++) {
          let nota = tonos[orden[i % 4] % tonos.length];
          if (nota > 52) nota -= 12;
          emitir('bajo', p, nota, a.inicio + b, 0.92, b % 2 === 0 ? 86 : 74);
        }
        break;
      }
      case 'bossa': {
        const baja = quinta > 52 ? quinta - 12 : quinta;
        [[0, r, 1.4], [1.5, baja, 0.5], [2, r, 1.4], [3.5, baja, 0.5]].forEach(function (x) {
          if (x[0] < a.pulsos - 1e-6) emitir('bajo', p, x[1], a.inicio + x[0], Math.min(x[2], a.pulsos - x[0]), x[0] % 1 === 0 ? 82 : 70);
        });
        break;
      }
      case 'marcato':
        for (let b = 0, i = 0; b < a.pulsos - 1e-6; b += 1, i++) emitir('bajo', p, i % 2 === 0 ? r : quinta > 52 ? quinta - 12 : quinta, a.inicio + b, 0.6, i % 2 === 0 ? 94 : 80);
        break;
      case 'boogie': {
        // boogie-woogie: raíz, tercera, quinta, sexta, séptima menor y de vuelta, a corcheas
        const subida = [0, 4, 7, 9, 10, 9, 7, 4];
        for (let b = 0, i = 0; b < a.pulsos - 1e-6; b += 0.5, i++) {
          let nota = r + subida[i % 8];
          if (nota > 54) nota -= 12;
          emitir('bajo', p, nota, a.inicio + b, 0.45, b % 1 === 0 ? 90 : 76);
        }
        break;
      }
      default: // redonda
        emitir('bajo', p, r, a.inicio, a.pulsos, 84);
    }
  }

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
    patronAcordes: patronAcordes,
    patronBajo: patronBajo,
    patronArpegio: patronArpegio,
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.Patrones = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
