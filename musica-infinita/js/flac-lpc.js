/*
 * FLAC: Predicción lineal (LPC): autocorrelación, Levinson-Durbin y cuantización de coeficientes.
 *
 * Navegador y Node. flac.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { planRice } = enNode ? require('./flac-rice.js') : raiz.FlacRice;

  const ORDENES_LPC = [4, 8, 12];

  const PRECISION_LPC = 13; // bits de cada coeficiente cuantizado (el formato admite de 5 a 15)

  /** Autocorrelación de x (con ventana de Tukey 0,5) hasta el retardo maxLag. */
  function autocorrelacion(x, n, maxLag, ventana, out) {
    const v = ventana;
    for (let i = 0; i < n; i++) v.datos[i] = x[i] * v.pesos[i];
    for (let l = 0; l <= maxLag; l++) {
      let s = 0;
      for (let i = l; i < n; i++) s += v.datos[i] * v.datos[i - l];
      out[l] = s;
    }
    return out;
  }

  const VENTANAS = new Map();

  function ventanaTukey(n) {
    let v = VENTANAS.get(n);
    if (v) return v;
    const pesos = new Float64Array(n);
    const borde = Math.floor((0.5 * (n - 1)) / 2); // el 25 % de cada extremo sube o baja suave
    for (let i = 0; i < n; i++) {
      if (i < borde) pesos[i] = 0.5 - 0.5 * Math.cos((Math.PI * i) / borde);
      else if (i >= n - borde) pesos[i] = 0.5 - 0.5 * Math.cos((Math.PI * (n - 1 - i)) / borde);
      else pesos[i] = 1;
    }
    v = { pesos: pesos, datos: new Float64Array(n) };
    VENTANAS.set(n, v);
    return v;
  }

  /** Levinson-Durbin: los coeficientes del predictor de cada orden, de 1 a maxOrden. */
  function levinson(r, maxOrden) {
    const porOrden = [];
    let a = new Float64Array(maxOrden + 1);
    let err = r[0];
    for (let m = 1; m <= maxOrden; m++) {
      if (!(err > 0)) break;
      let acc = r[m];
      for (let j = 1; j < m; j++) acc -= a[j] * r[m - j];
      const k = acc / err;
      const nuevo = new Float64Array(maxOrden + 1);
      for (let j = 1; j < m; j++) nuevo[j] = a[j] - k * a[m - j];
      nuevo[m] = k;
      a = nuevo;
      err *= 1 - k * k;
      porOrden[m] = Float64Array.from(a.subarray(1, m + 1));
    }
    return porOrden;
  }

  /** Coeficientes a enteros de `precision` bits con su desplazamiento, arrastrando el error de redondeo. */
  function cuantizar(coefs, precision) {
    let cmax = 0;
    for (const c of coefs) cmax = Math.max(cmax, Math.abs(c));
    if (!(cmax > 0)) return null;
    const log2 = Math.floor(Math.log2(cmax)) + 1;
    let shift = precision - log2 - 1;
    if (shift > 15) shift = 15;
    if (shift < 0) return null; // coeficientes enormes: que lo cubra el predictor fijo
    const tope = (1 << (precision - 1)) - 1;
    const q = new Int32Array(coefs.length);
    let error = 0;
    for (let i = 0; i < coefs.length; i++) {
      error += coefs[i] * Math.pow(2, shift);
      let v = Math.round(error);
      if (v > tope) v = tope;
      else if (v < -tope - 1) v = -tope - 1;
      q[i] = v;
      error -= v;
    }
    return { q: q, shift: shift };
  }

  /** Residuo del predictor lineal: x[i] menos la predicción (suma de coeficientes por muestras previas, desplazada). */
  function residuoLpc(x, n, q, shift, out) {
    const orden = q.length;
    const div = Math.pow(2, shift);
    for (let i = orden; i < n; i++) {
      let suma = 0;
      for (let j = 0; j < orden; j++) suma += q[j] * x[i - 1 - j];
      out[i] = x[i] - Math.floor(suma / div);
    }
  }

  /** Mejor predictor lineal de la lista de órdenes, por bits reales: {bits, orden, q, shift, plan} o null. */
  function mejorLpc(x, n, bps, tmp, u, maxParam) {
    const maxOrden = ORDENES_LPC[ORDENES_LPC.length - 1];
    if (n < maxOrden * 4) return null;
    const r = new Float64Array(maxOrden + 1);
    autocorrelacion(x, n, maxOrden, ventanaTukey(n), r);
    if (!(r[0] > 0)) return null;
    const coefs = levinson(r, maxOrden);
    let mejor = null;
    for (const orden of ORDENES_LPC) {
      if (!coefs[orden] || orden >= n) continue;
      const c = cuantizar(coefs[orden], PRECISION_LPC);
      if (!c) continue;
      residuoLpc(x, n, c.q, c.shift, tmp);
      for (let i = orden; i < n; i++) u[i] = tmp[i] >= 0 ? tmp[i] * 2 : -tmp[i] * 2 - 1;
      const plan = planRice(u, n, orden, maxParam);
      const bits = 8 + orden * bps + 4 + 5 + orden * PRECISION_LPC + 2 + 4 + plan.bits;
      if (!mejor || bits < mejor.bits) mejor = { bits: bits, orden: orden, q: c.q, shift: c.shift, plan: plan, res: Int32Array.from(tmp.subarray(0, n)) };
    }
    return mejor;
  }

  const API = {
    PRECISION_LPC: PRECISION_LPC,
    mejorLpc: mejorLpc,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.FlacLpc = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
