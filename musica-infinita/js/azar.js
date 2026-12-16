/*
 * Azar con semilla: el mismo número de semilla da siempre la misma secuencia.
 *
 * Es lo que hace determinista al compositor (generador.js): misma semilla, misma música.
 * Sin dependencias; sirve en el navegador y en Node.
 */
(function (raiz) {
  'use strict';

  function crearAzar(semilla) {
    let s = semilla >>> 0 || 1;
    function sig() {
      // mulberry32
      s = (s + 0x6d2b79f5) >>> 0;
      let t = s;
      t = Math.imul(t ^ (t >>> 15), t | 1);
      t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    }
    return {
      num: sig,
      entre: function (a, b) {
        return a + (b - a) * sig();
      },
      entero: function (a, b) {
        return a + Math.floor(sig() * (b - a + 1));
      },
      prob: function (p) {
        return sig() < p;
      },
      elegir: function (arr) {
        return arr[Math.floor(sig() * arr.length)];
      },
      /** Elige una clave de un Map o un objeto {clave: peso}. */
      ponderado: function (pesos) {
        const pares = pesos instanceof Map ? Array.from(pesos.entries()) : Object.entries(pesos);
        let total = 0;
        for (const p of pares) total += p[1];
        let r = sig() * total;
        for (const p of pares) {
          r -= p[1];
          if (r <= 0) return p[0];
        }
        return pares.length ? pares[pares.length - 1][0] : null;
      },
    };
  }

  function semillaDeTexto(s) {
    let h = 2166136261;
    for (let i = 0; i < s.length; i++) {
      h ^= s.charCodeAt(i);
      h = Math.imul(h, 16777619);
    }
    return h >>> 0;
  }

  const API = {
    crearAzar: crearAzar,
    semillaDeTexto: semillaDeTexto,
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.Azar = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
