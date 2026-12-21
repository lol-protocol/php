/*
 * Visualizaciones puras: barras del espectro con sus picos que caen, y colores de la cascada.
 *
 * Navegador y Node. visual-puro.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { acotar } = enNode ? require('./visual-puro-ajustes.js') : raiz.VisualPuroAjustes;

  /**
   * Las n barras del espectro, de 0 a 1, repartidas en escala logarítmica entre fMin y fMax.
   * frec es la FFT en bytes (0..255). Cada barra toma el máximo de sus bins.
   */
  function barrasEspectro(frec, sr, fftSize, n, fMin, fMax, out) {
    const res = out || new Float32Array(n);
    const binHz = sr / fftSize;
    const lo = fMin == null ? 30 : fMin;
    const hi = Math.min(fMax == null ? 18000 : fMax, sr / 2);
    for (let i = 0; i < n; i++) {
      const f0 = lo * Math.pow(hi / lo, i / n);
      const f1 = lo * Math.pow(hi / lo, (i + 1) / n);
      const b0 = Math.max(1, Math.floor(f0 / binHz));
      const b1 = Math.max(b0 + 1, Math.ceil(f1 / binHz));
      let v = 0;
      for (let b = b0; b < b1 && b < frec.length; b++) if (frec[b] > v) v = frec[b];
      res[i] = Math.pow(v / 255, 1.4);
    }
    return res;
  }

  function crearBarras(n) {
    return { n: n, alturas: new Float32Array(n), picos: new Float32Array(n), velPicos: new Float32Array(n) };
  }

  /**
   * Barras que suben de golpe y bajan con gravedad, y picos que se quedan arriba y caen
   * acelerando, como en Winamp. valores: 0..1 por barra; alto: píxeles de la pantalla.
   */
  function actualizarBarras(est, valores, alto, gravedad) {
    const g = gravedad == null ? 0.025 : gravedad;
    for (let i = 0; i < est.n; i++) {
      est.alturas[i] = Math.max(valores[i], est.alturas[i] - g);
      const h = est.alturas[i] * alto * 0.92;
      if (h > est.picos[i]) {
        est.picos[i] = h;
        est.velPicos[i] = 0;
      } else {
        est.velPicos[i] += 0.35;
        est.picos[i] = Math.max(0, est.picos[i] - est.velPicos[i]);
      }
    }
    return est;
  }

  /**
   * Color de una celda de la cascada (espectrograma) según su intensidad v (0..1): del azul
   * oscuro al blanco cálido pasando por el matiz de la paleta. La luz sube con v sin saltos.
   */
  function colorCascada(v, matiz) {
    const x = Number.isFinite(v) ? acotar(v, 0, 1) : 0;
    const h = (((matiz || 0) + 230 * (1 - x) * 0.35) % 360 + 360) % 360;
    return { h: h, s: Math.round(88 - 40 * x * x), l: Math.round((4 + 66 * Math.pow(x, 0.85)) * 10) / 10 };
  }

  /** Suaviza las barras del espectro: suben rápido (ataque) y bajan despacio (caída). */
  function suavizarBarras(actual, nuevo, ataque, caida) {
    for (let i = 0; i < actual.length; i++) {
      const v = nuevo[i] || 0;
      actual[i] += (v - actual[i]) * (v > actual[i] ? ataque : caida);
    }
    return actual;
  }

  const API = {
    barrasEspectro: barrasEspectro,
    crearBarras: crearBarras,
    actualizarBarras: actualizarBarras,
    colorCascada: colorCascada,
    suavizarBarras: suavizarBarras,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.VisualPuroEspectro = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
