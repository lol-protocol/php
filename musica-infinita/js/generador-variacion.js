/*
 * Variaciones de un material (adornos y cambios de ritmo).
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const T = enNode ? require('./teoria.js') : raiz.Teoria;
  const { GRADO_MIN, GRADO_MAX } = enNode ? require('./progresiones.js') : raiz.Progresiones;
  const { centrar } = enNode ? require('./voces.js') : raiz.Voces;

  /** Acorta la nota `n` a la mitad de lo que falta para `s` y devuelve el adorno (grado `g`) que llena la otra mitad. */
  function partirNota(n, s, g, fuerza) {
    const mitad = (s.inicio - n.inicio) / 2;
    n.dur = mitad;
    return { inicio: n.inicio + mitad, dur: mitad, g: g, alt: 0, vel: n.vel * fuerza };
  }

  /** Métodos que generador.js añade al prototipo de Generador. */
  const metodos = {
    /** Variación de un material: adornos, ritmo con puntillo, octava, final distinto. */
    variar: function (mat, intensidad, sec) {
      const az = this.azar;
      let notas = mat.notas.map(function (n) {
        return Object.assign({}, n);
      });
      const ops = [];
      if (az.prob(intensidad)) ops.push('adornos');
      if (az.prob(intensidad * 0.7)) ops.push('puntillo');
      if (az.prob(intensidad * 0.3)) ops.push('octava');
      if (az.prob(intensidad * 0.5)) ops.push('final');
      if (az.prob(intensidad * 0.15)) ops.push('espejo');
      if (!ops.length) ops.push('final');
      for (const op of ops) {
        if (op === 'adornos') {
          const out = [];
          for (let i = 0; i < notas.length; i++) {
            const n = notas[i];
            const s = notas[i + 1];
            out.push(n);
            if (s && Math.abs(s.g - n.g) === 2 && n.dur >= 1 && s.inicio - n.inicio >= 1 && az.prob(0.6)) {
              out.push(partirNota(n, s, (n.g + s.g) / 2, 0.85));
            } else if (s && Math.abs(s.g - n.g) === 0 && n.dur >= 1 && az.prob(0.4)) {
              out.push(partirNota(n, s, n.g + 1, 0.8));
            }
          }
          notas = out;
        } else if (op === 'puntillo') {
          for (let i = 0; i + 1 < notas.length; i++) {
            const a = notas[i];
            const b = notas[i + 1];
            const ioi = b.inicio - a.inicio;
            if (Math.abs(ioi - 1) < 1e-6 && Math.abs(a.dur - 1) < 0.1 && T.mod(a.inicio, 1) === 0 && az.prob(0.5)) {
              b.inicio = a.inicio + 0.75;
              a.dur = 0.75;
              b.dur += 0.25;
              i++;
            }
          }
        } else if (op === 'octava') {
          const sube = az.prob(0.5) ? 7 : -7;
          if (notas.every(function (n) { return n.g + sube >= GRADO_MIN && n.g + sube <= GRADO_MAX + 3; })) {
            for (const n of notas) n.g += sube;
          }
        } else if (op === 'final' && notas.length) {
          const ult = notas[notas.length - 1];
          ult.g = Math.round(ult.g / 7) * 7 + (az.prob(0.5) ? 0 : 4);
          ult.alt = 0;
        } else if (op === 'espejo' && notas.length > 2) {
          const eje = notas[0].g;
          for (const n of notas) {
            n.g = eje - (n.g - eje);
            n.alt = -n.alt;
          }
          centrar(notas);
        }
      }
      for (const n of notas) n.g = Math.round(n.g);
      return Object.assign({}, mat, { notas: notas, variado: true });
    },
  };

  const API = { metodos: metodos };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.GeneradorVariacion = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
