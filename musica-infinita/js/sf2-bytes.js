/*
 * SoundFont: Ayudas de bajo nivel: bytes, nombres, intersección de rangos y acotar un valor.
 *
 * Navegador y Node. sf2.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  function aBytes(d) {
    if (d instanceof Uint8Array) return d;
    if (d instanceof ArrayBuffer) return new Uint8Array(d);
    return new Uint8Array(d.buffer, d.byteOffset, d.byteLength);
  }

  function id4(b, i) {
    return String.fromCharCode(b[i], b[i + 1], b[i + 2], b[i + 3]);
  }

  function nombre20(b, i) {
    let s = '';
    for (let k = 0; k < 20 && b[i + k]; k++) s += String.fromCharCode(b[i + k]);
    return s.trim();
  }

  function nombre20Largo(b, p, l) {
    let s = '';
    for (let k = 0; k < l && b[p + k]; k++) s += String.fromCharCode(b[p + k]);
    return s.trim();
  }

  function interseccion(a, c) {
    if (!a || !c) return null;
    const lo = Math.max(a[0], c[0]);
    const hi = Math.min(a[1], c[1]);
    return lo <= hi ? [lo, hi] : null;
  }

  function acotar(x, lo, hi) {
    return x < lo ? lo : x > hi ? hi : x;
  }

  const API = {
    acotar: acotar,
    aBytes: aBytes,
    id4: id4,
    nombre20: nombre20,
    nombre20Largo: nombre20Largo,
    interseccion: interseccion,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Sf2Bytes = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
