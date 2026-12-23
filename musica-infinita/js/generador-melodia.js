/*
 * Melodía y contramelodía del generador.
 * La melodía libre sale de una cadena de Markov entrenada con las canciones (generador-modelo.js); la
 * contramelodía va en terceras o responde en los silencios, con notas del acorde.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { GRADO_MIN, GRADO_MAX } = enNode ? require('./progresiones.js') : raiz.Progresiones;
  const { esTiempoFuerte, acordeEnLista, cercaDeTonica, notaDeAcordeCercana } = enNode ? require('./voces.js') : raiz.Voces;
  const { claveToken, leerToken } = enNode ? require('./generador-modelo.js') : raiz.GeneradorModelo;

  /** Métodos que generador.js añade al prototipo de Generador. */
  const metodos = {
    melodiaMarkov: function (sec, pulsos, acordes, modo, cadencia) {
      modo = modo || sec.modo;
      const az = this.azar;
      const mel = this.modelo.melodico;
      const notas = [];
      let t = 0;
      let g = null;
      const hist = ['^'];
      let guarda = 0;
      while (t < pulsos - 0.2 && guarda++ < 200) {
        let tok = null;
        for (let o = 3; o >= 1 && !tok; o--) {
          if (hist.length < o) continue;
          const ops = mel.get(hist.slice(-o).join(','));
          if (ops && ops.size) {
            for (let intento = 0; intento < 6; intento++) {
              const cand = az.ponderado(ops);
              const lt = leerToken(cand);
              const ng = g === null ? null : g + (isNaN(lt.dg) ? 0 : lt.dg);
              if (ng === null || (ng >= GRADO_MIN && ng <= GRADO_MAX)) {
                tok = cand;
                break;
              }
            }
          }
        }
        let dg;
        let ioi;
        if (tok) {
          const lt = leerToken(tok);
          ioi = lt.ioi;
          if (tok.charAt(0) === 'i') {
            dg = null;
            g = g === null ? Number(tok.slice(1, tok.indexOf('|'))) : g;
          } else dg = lt.dg;
        } else {
          // sin modelo: paso a paso por la escala
          dg = az.elegir([-2, -1, -1, 0, 1, 1, 2, 3, -3]);
          ioi = az.elegir([0.5, 1, 1, 1, 2]);
        }
        if (g === null) g = notaDeAcordeCercana(az.elegir([2, 4, 4, 7]), acordes[0], sec, modo);
        else if (dg != null) g += dg;
        if (g < GRADO_MIN) g += 7;
        if (g > GRADO_MAX) g -= 7;
        if (t + ioi > pulsos) ioi = pulsos - t;
        // en tiempo fuerte, a una nota del acorde
        const ac = acordeEnLista(acordes, t);
        if (ac && esTiempoFuerte(t, sec.pulsosCompas) && az.prob(0.75)) g = notaDeAcordeCercana(g, ac, sec, modo);
        notas.push({ inicio: t, dur: ioi > 1.5 ? ioi * 0.9 : ioi, g: g, alt: 0, vel: 88 });
        hist.push(tok || claveToken(dg || 0, ioi));
        t += ioi;
      }
      // cierre: la última nota, larga y del acorde
      if (notas.length) {
        const ult = notas[notas.length - 1];
        const ac = acordeEnLista(acordes, ult.inicio);
        if (ac) ult.g = notaDeAcordeCercana(ult.g, ac, sec, modo);
        // cadencia auténtica: la melodía cae sobre la tónica
        if (cadencia === 'autentica') ult.g = cercaDeTonica(ult.g);
        ult.dur = Math.max(ult.dur, pulsos - ult.inicio);
      }
      return notas;
    },

    /**
     * Segunda voz: en terceras por debajo de la melodía (saltándose algunas notas), o una
     * respuesta que llena sus silencios con notas del acorde, en sentido contrario al último
     * intervalo de la melodía, y una nota larga bajo cada nota larga.
     */
    contramelodia: function (mat, sec, modo) {
      const az = this.azar;
      const mel = mat.notas;
      const out = [];
      if (mel.length < 2) return out;
      const dentro = function (g) {
        while (g < GRADO_MIN - 3) g += 7;
        while (g > GRADO_MAX) g -= 7;
        return g;
      };
      const terceras = function () {
        for (let i = 0; i < mel.length; i++) {
          const m = mel[i];
          if (m.dur < 0.5 || (i % 2 === 1 && az.prob(0.35))) continue;
          let g = m.g - 2;
          const ac = acordeEnLista(mat.acordes, m.inicio);
          if (ac && esTiempoFuerte(m.inicio, sec.pulsosCompas)) g = notaDeAcordeCercana(g, ac, sec, modo);
          if (g >= m.g) g = m.g - 2; // nunca en unísono ni por encima
          out.push({ inicio: m.inicio, dur: m.dur, g: dentro(g), alt: 0, vel: (m.vel || 90) * 0.7 });
        }
      };
      if (sec.contraTipo === 'terceras') {
        terceras();
        return out;
      }
      for (let i = 0; i < mel.length; i++) {
        const m = mel[i];
        const ac = acordeEnLista(mat.acordes, m.inicio);
        const sigInicio = i + 1 < mel.length ? mel[i + 1].inicio : mat.pulsos;
        const libre = sigInicio - (m.inicio + m.dur);
        if (m.dur >= 3 && ac) {
          // una nota larga: debajo, una nota del acorde que la sostiene
          out.push({ inicio: m.inicio, dur: m.dur, g: dentro(notaDeAcordeCercana(m.g - 4, ac, sec, modo)), alt: 0, vel: (m.vel || 90) * 0.6 });
        }
        if (libre >= 1 && ac) {
          // un silencio: una figurita por grados conjuntos, contraria al último movimiento
          const subida = i > 0 ? mel[i].g - mel[i - 1].g : 0;
          const dir = subida > 0 ? -1 : 1;
          const cuantas = Math.min(4, Math.floor(Math.min(libre, 2) / 0.5));
          let g = notaDeAcordeCercana(m.g - 3, ac, sec, modo);
          for (let k = 0; k < cuantas; k++) {
            out.push({ inicio: m.inicio + m.dur + k * 0.5, dur: 0.5, g: dentro(g), alt: 0, vel: 62 });
            g += dir;
          }
        }
      }
      if (!out.length) terceras(); // una melodía sin silencios ni notas largas: terceras
      out.sort(function (a, b) { return a.inicio - b.inicio; });
      return out;
    },
  };

  const API = { metodos: metodos };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.GeneradorMelodia = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
