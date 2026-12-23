/*
 * FLAC: Predictores fijos y código de Rice: residuos, órdenes y particiones.
 *
 * Navegador y Node. flac.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  // Residuo del predictor fijo de orden o.
  function residuo(x, n, o, out) {
    switch (o) {
      case 0:
        for (let i = 0; i < n; i++) out[i] = x[i];
        break;
      case 1:
        for (let i = 1; i < n; i++) out[i] = x[i] - x[i - 1];
        break;
      case 2:
        for (let i = 2; i < n; i++) out[i] = x[i] - 2 * x[i - 1] + x[i - 2];
        break;
      case 3:
        for (let i = 3; i < n; i++) out[i] = x[i] - 3 * x[i - 1] + 3 * x[i - 2] - x[i - 3];
        break;
      default:
        for (let i = 4; i < n; i++) out[i] = x[i] - 4 * x[i - 1] + 6 * x[i - 2] - 4 * x[i - 3] + x[i - 4];
    }
  }

  function sumaAbs(r, desde, n) {
    let s = 0;
    for (let i = desde; i < n; i++) s += r[i] < 0 ? -r[i] : r[i];
    return s;
  }

  /** Mejor orden fijo para x: {orden, estimacion} (estimación en "suma de residuos"). */
  function mejorOrden(x, n, tmp) {
    let mejor = 0;
    let est = Infinity;
    const maxO = Math.min(4, n - 1);
    for (let o = 0; o <= maxO; o++) {
      residuo(x, n, o, tmp);
      const s = sumaAbs(tmp, o, n) / Math.max(1, n - o);
      if (s < est) {
        est = s;
        mejor = o;
      }
    }
    return { orden: mejor, estimacion: est };
  }

  /** El residuo sin signo (0, -1, 1, -2… pasan a 0, 1, 2, 3…), que es lo que codifica Rice. */
  function plegarSigno(res, desde, n, out) {
    for (let i = desde; i < n; i++) out[i] = res[i] >= 0 ? res[i] * 2 : -res[i] * 2 - 1;
  }

  function bitsRice(u, desde, hasta, k) {
    let s = (hasta - desde) * (k + 1);
    for (let i = desde; i < hasta; i++) s += u[i] >>> k;
    return s;
  }

  /** Plan de particiones de Rice: {ordenParticion, parametros[], bits}. */
  function planRice(u, n, orden, maxParam) {
    let mejor = null;
    let maxPO = 0;
    while (maxPO < 8 && n % (1 << (maxPO + 1)) === 0 && (n >> (maxPO + 1)) > orden) maxPO++;
    for (let po = 0; po <= maxPO; po++) {
      const partes = 1 << po;
      const tam = n >> po;
      const params = [];
      let total = 0;
      for (let p = 0; p < partes; p++) {
        const desde = p === 0 ? orden : p * tam;
        const hasta = (p + 1) * tam;
        let suma = 0;
        for (let i = desde; i < hasta; i++) suma += u[i];
        const media = suma / Math.max(1, hasta - desde);
        const k0 = media > 1 ? Math.floor(Math.log2(media)) : 0;
        let mk = k0;
        let mb = Infinity;
        for (let k = Math.max(0, k0 - 1); k <= Math.min(maxParam, k0 + 1); k++) {
          const b = bitsRice(u, desde, hasta, k);
          if (b < mb) {
            mb = b;
            mk = k;
          }
        }
        params.push(mk);
        total += mb + (maxParam > 14 ? 5 : 4);
      }
      if (!mejor || total < mejor.bits) mejor = { ordenParticion: po, parametros: params, bits: total };
    }
    return mejor;
  }

  const API = {
    planRice: planRice,
    plegarSigno: plegarSigno,
    residuo: residuo,
    mejorOrden: mejorOrden,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.FlacRice = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
