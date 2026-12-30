/*
 * DSP: filtros, normalización, ruido, síntesis aditiva y Karplus-Strong.
 *
 * Navegador y Node. dsp.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  /** Biquad RBJ en JS (pasa-bajos, pasa-altos o pasa-banda), aplicado en el lugar. */
  function biquad(x, sr, tipo, f, q) {
    const w = (2 * Math.PI * Math.min(f, sr * 0.45)) / sr;
    const cs = Math.cos(w);
    const al = Math.sin(w) / (2 * (q || 0.707));
    let b0;
    let b1;
    let b2;
    if (tipo === 'altos') {
      b0 = (1 + cs) / 2;
      b1 = -(1 + cs);
      b2 = b0;
    } else if (tipo === 'banda') {
      b0 = al;
      b1 = 0;
      b2 = -al;
    } else {
      b0 = (1 - cs) / 2;
      b1 = 1 - cs;
      b2 = b0;
    }
    const a0 = 1 + al;
    const a1 = -2 * cs;
    const a2 = 1 - al;
    let x1 = 0;
    let x2 = 0;
    let y1 = 0;
    let y2 = 0;
    for (let i = 0; i < x.length; i++) {
      const y = (b0 * x[i] + b1 * x1 + b2 * x2 - a1 * y1 - a2 * y2) / a0;
      x2 = x1;
      x1 = x[i];
      y2 = y1;
      y1 = y;
      x[i] = y;
    }
    return x;
  }

  function normalizar(x, pico) {
    let m = 0;
    for (let i = 0; i < x.length; i++) m = Math.max(m, Math.abs(x[i]));
    if (m > 0) {
      const k = pico / m;
      for (let i = 0; i < x.length; i++) x[i] *= k;
    }
    return x;
  }

  function ruido(semilla) {
    let s = semilla >>> 0 || 1;
    return function () {
      s ^= s << 13;
      s ^= s >>> 17;
      s ^= s << 5;
      return ((s >>> 0) / 4294967296) * 2 - 1;
    };
  }

  /** Suma de parciales: [{r: razón, a: amplitud, d: decaimiento en s}] con un ataque corto. */
  function aditivo(sr, f, dur, parciales, ataque, opciones) {
    const n = Math.floor(sr * dur);
    const x = new Float32Array(n);
    const ny = sr * 0.45;
    const trem = opciones && opciones.tremolo;
    for (const p of parciales) {
      const fp = f * p.r;
      if (fp >= ny) continue;
      const w = (2 * Math.PI * fp) / sr;
      const k = Math.exp(-1 / (p.d * sr));
      let env = p.a;
      const fase = p.fase || 0;
      // oscilador por rotación (rápido y estable)
      let c = Math.cos(fase);
      let s = Math.sin(fase);
      const cw = Math.cos(w);
      const sw = Math.sin(w);
      for (let i = 0; i < n; i++) {
        x[i] += s * env;
        const c2 = c * cw - s * sw;
        s = s * cw + c * sw;
        c = c2;
        env *= k;
        if (env < 1e-5) break;
      }
    }
    const na = Math.max(1, Math.floor(sr * ataque));
    for (let i = 0; i < na && i < n; i++) x[i] *= i / na;
    if (trem) {
      for (let i = 0; i < n; i++) x[i] *= 1 - trem.prof * (0.5 + 0.5 * Math.sin((2 * Math.PI * trem.f * i) / sr));
    }
    return x;
  }

  /** Karplus-Strong: cuerda pulsada. brillo 0..1 (cuánto ruido agudo tiene el ataque). */
  function karplus(sr, f, dur, brillo, decaimiento, semilla) {
    const n = Math.floor(sr * dur);
    const x = new Float32Array(n);
    // la línea no puede ser más corta que 2 muestras: una nota más aguda que la mitad de la tasa de muestreo
    // daría una fracción negativa, el pasa-todo de afinación pasaría de 1 y las muestras crecerían sin límite
    const largo = Math.max(2, sr / f);
    const N = Math.floor(largo);
    const frac = largo - N; // afinación fina con un pasa-todo de primer orden
    const coef = (1 - frac) / (1 + frac);
    const linea = new Float32Array(N);
    const r = ruido(semilla);
    let prev = 0;
    for (let i = 0; i < N; i++) {
      const v = r();
      prev = prev + brillo * (v - prev); // excitación filtrada
      linea[i] = prev;
    }
    // quita el promedio para que no quede corriente continua
    let m = 0;
    for (let i = 0; i < N; i++) m += linea[i];
    m /= N;
    for (let i = 0; i < N; i++) linea[i] -= m;
    // pérdida por vuelta: el tono dura ~"decaimiento" segundos a 440 Hz
    const perdida = Math.pow(0.001, 1 / (decaimiento * f));
    let idx = 0;
    let apX = 0;
    let apY = 0;
    let ant = linea[N - 1];
    for (let i = 0; i < n; i++) {
      const actual = linea[idx];
      const y = 0.5 * (actual + ant) * perdida;
      ant = actual;
      // pasa-todo para la fracción de muestra
      const ap = coef * y + apX - coef * apY;
      apX = y;
      apY = ap;
      linea[idx] = ap;
      x[i] = actual;
      idx = idx + 1 === N ? 0 : idx + 1;
    }
    return x;
  }

  const API = {
    biquad: biquad,
    normalizar: normalizar,
    ruido: ruido,
    aditivo: aditivo,
    karplus: karplus,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.DspSintesis = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
