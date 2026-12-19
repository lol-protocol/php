/*
 * FLAC: Escritura de una subtrama (constante, literal, fija o LPC) y utilidades de cabecera.
 *
 * Navegador y Node. flac.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { residuo, mejorOrden, planRice } = enNode ? require('./flac-rice.js') : raiz.FlacRice;
  const { PRECISION_LPC, mejorLpc } = enNode ? require('./flac-lpc.js') : raiz.FlacLpc;

  function escribirResiduo(w, res, n, orden, plan, maxParam) {
    const ancho = maxParam > 14 ? 5 : 4;
    w.escribir(maxParam > 14 ? 1 : 0, 2);
    w.escribir(plan.ordenParticion, 4);
    const tam = n >> plan.ordenParticion;
    for (let p = 0; p < plan.parametros.length; p++) {
      const k = plan.parametros[p];
      w.escribir(k, ancho);
      const desde = p === 0 ? orden : p * tam;
      const hasta = (p + 1) * tam;
      for (let i = desde; i < hasta; i++) {
        const e = res[i];
        const v = e >= 0 ? e * 2 : -e * 2 - 1;
        w.ceros(Math.floor(v / Math.pow(2, k)));
        w.escribir(1, 1);
        if (k) w.escribir(v % Math.pow(2, k), k);
      }
    }
  }

  /** Escribe una subtrama de un canal (bps bits por muestra): constante, literal, predictor fijo o lineal, la más corta. */
  function escribirSubtrama(w, x, n, bps, tmp, u) {
    // constante (silencio, por ejemplo)
    let constante = true;
    for (let i = 1; i < n && constante; i++) if (x[i] !== x[0]) constante = false;
    if (constante) {
      w.escribir(0, 1);
      w.escribir(0, 6);
      w.escribir(0, 1);
      w.escribir(x[0] & ((1 << bps) - 1), bps);
      return;
    }
    const maxParam = bps > 16 ? 30 : 14;
    const o = mejorOrden(x, n, tmp).orden;
    residuo(x, n, o, tmp);
    for (let i = o; i < n; i++) u[i] = tmp[i] >= 0 ? tmp[i] * 2 : -tmp[i] * 2 - 1;
    const plan = planRice(u, n, o, maxParam);
    const bitsFijo = 8 + o * bps + 2 + 4 + plan.bits;
    const resFijo = Int32Array.from(tmp.subarray(0, n));
    const lpc = mejorLpc(x, n, bps, tmp, u, maxParam);
    const bitsLpc = lpc ? lpc.bits : Infinity;
    if (Math.min(bitsFijo, bitsLpc) >= 8 + n * bps) {
      // verbatim: no comprime
      w.escribir(0, 1);
      w.escribir(1, 6);
      w.escribir(0, 1);
      for (let i = 0; i < n; i++) w.escribir(x[i] & ((1 << bps) - 1), bps);
      return;
    }
    if (bitsLpc < bitsFijo) {
      const orden = lpc.orden;
      w.escribir(0, 1);
      w.escribir(32 | (orden - 1), 6); // 1xxxxx: lineal de orden xxxxx + 1
      w.escribir(0, 1);
      for (let i = 0; i < orden; i++) w.escribir(x[i] & ((1 << bps) - 1), bps);
      w.escribir(PRECISION_LPC - 1, 4);
      w.escribir(lpc.shift, 5);
      for (let i = 0; i < orden; i++) w.escribir(lpc.q[i] & ((1 << PRECISION_LPC) - 1), PRECISION_LPC);
      escribirResiduo(w, lpc.res, n, orden, lpc.plan, maxParam);
      return;
    }
    w.escribir(0, 1);
    w.escribir(8 | o, 6); // 001xxx: fijo de orden xxx
    w.escribir(0, 1);
    for (let i = 0; i < o; i++) w.escribir(x[i] & ((1 << bps) - 1), bps);
    escribirResiduo(w, resFijo, n, o, plan, maxParam);
  }

  function utf8Numero(w, v) {
    if (v < 0x80) {
      w.escribir(v, 8);
      return;
    }
    let n = 2;
    while (v >= Math.pow(2, 5 * n + 1)) n++;
    const primero = (0xff00 >> n) & 0xff;
    w.escribir(primero | (Math.floor(v / Math.pow(2, 6 * (n - 1))) & (0xff >> (n + 1))), 8);
    for (let i = n - 2; i >= 0; i--) w.escribir(0x80 | (Math.floor(v / Math.pow(2, 6 * i)) & 0x3f), 8);
  }

  const CODIGO_FRECUENCIA = { 88200: 1, 176400: 2, 192000: 3, 8000: 4, 16000: 5, 22050: 6, 24000: 7, 32000: 8, 44100: 9, 48000: 10, 96000: 11 };

  const CODIGO_BITS = { 8: 1, 12: 2, 16: 4, 20: 5, 24: 6 };

  const API = {
    escribirSubtrama: escribirSubtrama,
    utf8Numero: utf8Numero,
    CODIGO_FRECUENCIA: CODIGO_FRECUENCIA,
    CODIGO_BITS: CODIGO_BITS,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.FlacSubtrama = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
