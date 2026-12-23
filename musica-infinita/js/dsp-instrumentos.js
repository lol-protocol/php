/*
 * DSP: las recetas pre-renderizadas de cada instrumento y de la batería.
 *
 * Navegador y Node. dsp.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { frecuencia } = enNode ? require('./dsp-recetas.js') : raiz.DspRecetas;
  const { biquad, normalizar, ruido, aditivo, karplus } = enNode ? require('./dsp-sintesis.js') : raiz.DspSintesis;
  const { acotar } = enNode ? require('./utilidades.js') : raiz.Utilidades;

  // Cada receta calcula la nota sin normalizar: recibe la nota MIDI, su frecuencia y la tasa de muestreo.
  const RECETAS = {
    piano: function (nota, f, sr) {
      const dur = acotar(6.5 - (nota - 36) * 0.07, 1.6, 6);
      const B = 0.00008 * Math.pow(2, (nota - 60) / 18); // inarmonicidad de la cuerda
      const ps = [];
      for (let k = 1; k <= 24; k++) {
        const r = k * Math.sqrt(1 + B * k * k);
        const a = Math.pow(k, -1.05) * (0.25 + Math.abs(Math.sin((Math.PI * k) / 7.3)));
        // los parciales agudos se apagan antes, y más en las notas agudas (nunca negativo)
        const d = Math.min(dur, (dur * 0.55) / (1 + 0.45 * (k - 1)) / Math.exp((nota - 60) * 0.006 * k));
        ps.push({ r: r, a: a * 0.65, d: d });
        ps.push({ r: r * 1.0006, a: a * 0.35, d: d * 1.6, fase: 1.3 }); // segunda cuerda: batido
        ps.push({ r: r, a: a * 0.4, d: d * 0.12 }); // golpe inicial más brillante
      }
      const x = aditivo(sr, f, dur, ps, 0.002);
      // martillo: un golpecito de ruido filtrado
      const r = ruido(nota * 7 + 1);
      const nm = Math.floor(sr * 0.012);
      const golpe = new Float32Array(nm);
      for (let i = 0; i < nm; i++) golpe[i] = r() * (1 - i / nm);
      biquad(golpe, sr, 'banda', Math.min(4000, f * 6), 0.8);
      normalizar(x, 1);
      for (let i = 0; i < nm; i++) x[i] += golpe[i] * 0.12;
      return x;
    },
    epiano: function (nota, f, sr) {
      // FM tipo Rhodes: el índice de modulación cae rápido (la "campanita" del ataque)
      const dur = 3.2;
      const n = Math.floor(sr * dur);
      const x = new Float32Array(n);
      const w = (2 * Math.PI * f) / sr;
      const wt = (2 * Math.PI * f * 14) / sr;
      const tine = f * 14 < sr * 0.45;
      for (let i = 0; i < n; i++) {
        const t = i / sr;
        const I = 1.6 * Math.exp(-t / 0.25) + 0.15;
        const env = Math.exp(-t / (1.6 - (nota - 60) * 0.01)) * Math.min(1, t / 0.003);
        let v = Math.sin(w * i + I * Math.sin(w * i));
        if (tine) v += 0.18 * Math.sin(wt * i) * Math.exp(-t / 0.04);
        x[i] = v * env;
      }
      return x;
    },
    clave: function (nota, f, sr) {
      const x = karplus(sr, f, 2.2, 0.95, 1.4, nota * 13 + 5);
      biquad(x, sr, 'altos', f * 0.8, 0.7);
      return x;
    },
    vibrafono: function (nota, f, sr) {
      return aditivo(sr, f, 4, [{ r: 1, a: 1, d: 2.2 }, { r: 4, a: 0.25, d: 0.5 }, { r: 10, a: 0.05, d: 0.1 }], 0.002, { tremolo: { f: 5.2, prof: 0.35 } });
    },
    marimba: function (nota, f, sr) {
      return aditivo(sr, f, 1.4, [{ r: 1, a: 1, d: 0.45 }, { r: 3.93, a: 0.3, d: 0.08 }, { r: 9.9, a: 0.08, d: 0.02 }], 0.003);
    },
    // caja de música / celesta: parciales casi armónicos que se apagan pronto
    campana: function (nota, f, sr) {
      return aditivo(sr, f, 3, [{ r: 1, a: 1, d: 1.1 }, { r: 2.01, a: 0.35, d: 0.5 }, { r: 3.94, a: 0.22, d: 0.25 }, { r: 5.33, a: 0.1, d: 0.12 }, { r: 8.1, a: 0.05, d: 0.05 }], 0.001);
    },
    guitarra: function (nota, f, sr) {
      return karplus(sr, f, 3.5, 0.55, 2.4, nota * 31 + 7);
    },
    arpa: function (nota, f, sr) {
      return karplus(sr, f, 4, 0.3, 3.2, nota * 17 + 3);
    },
    pizzicato: function (nota, f, sr) {
      return karplus(sr, f, 1.2, 0.4, 0.5, nota * 19 + 11);
    },
    bajo: function (nota, f, sr) {
      const k = karplus(sr, f, 2.5, 0.25, 2.2, nota * 23 + 9);
      const s = aditivo(sr, f, 2.5, [{ r: 1, a: 0.6, d: 1.2 }, { r: 2, a: 0.15, d: 0.5 }], 0.004);
      normalizar(k, 1);
      const x = new Float32Array(k.length);
      for (let i = 0; i < x.length; i++) x[i] = k[i] * 0.6 + s[i];
      biquad(x, sr, 'bajos', 1800, 0.7);
      return x;
    },
  };

  // un instrumento que no tiene receta suena como un tono simple
  function tonoSimple(nota, f, sr) {
    return aditivo(sr, f, 1, [{ r: 1, a: 1, d: 0.5 }], 0.005);
  }

  function renderizar(tipo, nota, sr) {
    const receta = Object.prototype.hasOwnProperty.call(RECETAS, tipo) ? RECETAS[tipo] : tonoSimple;
    return normalizar(receta(nota, frecuencia(nota), sr), 0.9);
  }

  function renderizarBateria(nota, sr) {
    const r = ruido(nota * 101 + 3);
    let x;
    const n = function (s) { return new Float32Array(Math.floor(sr * s)); };
    if (nota === 35 || nota === 36) {
      x = n(0.6);
      let fase = 0;
      for (let i = 0; i < x.length; i++) {
        const t = i / sr;
        const f = 45 + 110 * Math.exp(-t / 0.035);
        fase += (2 * Math.PI * f) / sr;
        x[i] = Math.sin(fase) * Math.exp(-t / 0.28) + (i < sr * 0.003 ? r() * 0.4 : 0);
      }
    } else if (nota === 38 || nota === 40 || nota === 37 || nota === 39) {
      x = n(0.4);
      const ruidoS = n(0.4);
      for (let i = 0; i < x.length; i++) ruidoS[i] = r();
      biquad(ruidoS, sr, 'altos', nota === 39 ? 900 : 1500, 0.7);
      let fase = 0;
      for (let i = 0; i < x.length; i++) {
        const t = i / sr;
        fase += (2 * Math.PI * (175 + 30 * Math.exp(-t / 0.02))) / sr;
        const ton = nota === 39 ? 0 : Math.sin(fase) * Math.exp(-t / 0.06) * 0.7;
        const dec = nota === 37 ? 0.03 : nota === 39 ? 0.09 : 0.15;
        x[i] = ton + ruidoS[i] * Math.exp(-t / dec);
      }
    } else if (nota === 42 || nota === 44 || nota === 46 || nota === 54 || nota === 49 || nota === 57 || nota === 51 || nota === 59 || nota === 53 || nota === 52 || nota === 55) {
      // platillos: suma de ondas cuadradas inarmónicas + ruido, filtradas arriba
      const largo = nota === 46 ? 0.5 : nota === 49 || nota === 57 || nota === 52 || nota === 55 ? 2.2 : nota === 51 || nota === 59 || nota === 53 ? 1.4 : 0.12;
      const dec = nota === 46 ? 0.2 : largo > 2 ? 0.9 : largo > 1 ? 0.5 : 0.035;
      x = n(largo);
      const fs = [205.3, 304.4, 369.6, 522.7, 540, 800];
      for (let i = 0; i < x.length; i++) {
        const t = i / sr;
        let m = 0;
        for (const f of fs) m += Math.sin(2 * Math.PI * f * 2.3 * t) > 0 ? 1 : -1;
        x[i] = (m / 6) * 0.6 + r() * 0.6;
        x[i] *= Math.exp(-t / dec);
      }
      biquad(x, sr, 'altos', nota === 51 || nota === 59 ? 5000 : 7000, 0.7);
      biquad(x, sr, 'altos', 6000, 0.7);
    } else if (nota >= 41 && nota <= 50) {
      // timbales (toms)
      const base = 70 + (nota - 41) * 18;
      x = n(0.6);
      let fase = 0;
      for (let i = 0; i < x.length; i++) {
        const t = i / sr;
        fase += (2 * Math.PI * (base + base * 0.6 * Math.exp(-t / 0.05))) / sr;
        x[i] = Math.sin(fase) * Math.exp(-t / 0.25) + r() * 0.15 * Math.exp(-t / 0.02);
      }
    } else if (nota === 56) {
      x = aditivo(sr, 560, 0.4, [{ r: 1, a: 1, d: 0.08 }, { r: 1.48, a: 0.8, d: 0.08 }], 0.001);
    } else {
      // percusión que no conocemos: un golpe corto de ruido
      x = n(0.15);
      for (let i = 0; i < x.length; i++) x[i] = r() * Math.exp(-i / (sr * 0.03));
      biquad(x, sr, 'banda', 2000 + nota * 20, 1.2);
    }
    return normalizar(x, 0.9);
  }

  const API = {
    renderizar: renderizar,
    renderizarBateria: renderizarBateria,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.DspInstrumentos = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
