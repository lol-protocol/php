/*
 * Utilidades compartidas por varios módulos: acotar un número, pasar a bytes lo que llegue de
 * un archivo y el canal MIDI de la batería. Navegador y Node. Se carga antes que los demás.
 */
(function (raiz) {
  'use strict';

  // El canal 10 de General MIDI, que aquí se cuenta desde 0: lleva la batería, no notas con tono.
  const CANAL_BATERIA = 9;

  /** x dentro de [lo, hi] (se espera lo <= hi). Un NaN se queda como NaN. */
  function acotar(x, lo, hi) {
    return x < lo ? lo : x > hi ? hi : x;
  }

  /** Un Uint8Array a partir de un ArrayBuffer o de cualquier vista; lanza TypeError con otra cosa. */
  function aBytes(datos) {
    if (datos instanceof Uint8Array) return datos;
    if (datos instanceof ArrayBuffer) return new Uint8Array(datos);
    if (ArrayBuffer.isView(datos)) return new Uint8Array(datos.buffer, datos.byteOffset, datos.byteLength);
    throw new TypeError('Se esperaba un ArrayBuffer o un Uint8Array');
  }

  const API = {
    CANAL_BATERIA: CANAL_BATERIA,
    acotar: acotar,
    aBytes: aBytes,
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.Utilidades = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
