/*
 * DSP: respuesta al impulso de la reverberación.
 *
 * Navegador y Node. dsp.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { ruido } = enNode ? require('./dsp-sintesis.js') : raiz.DspSintesis;

  function impulso(ctx, segundos, semilla) {
    const sr = ctx.sampleRate;
    const n = Math.floor(sr * segundos);
    const buf = ctx.createBuffer(2, n, sr);
    for (let c = 0; c < 2; c++) {
      const d = buf.getChannelData(c);
      const r = ruido(semilla + c * 977);
      let lp = 0;
      const pre = Math.floor(sr * 0.018);
      for (let i = pre; i < n; i++) {
        const t = (i - pre) / sr;
        // se oscurece con el tiempo, como una sala de verdad
        const a = 0.9 * Math.exp(-t / (segundos * 0.35)) + 0.08;
        lp = lp + a * (r() - lp);
        d[i] = lp * Math.exp((-6.9 * t) / segundos);
      }
      // primeras reflexiones
      for (let k = 0; k < 8; k++) {
        const pos = pre + Math.floor(sr * (0.007 + k * 0.011 + c * 0.003));
        if (pos < n) d[pos] += (0.5 - k * 0.05) * (k % 2 ? -1 : 1);
      }
    }
    return buf;
  }

  const API = {
    impulso: impulso,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.DspImpulso = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
