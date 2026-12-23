/*
 * Lo que usan varios módulos sin relación entre sí: acotar un número, pasar a bytes y leer un archivo
 * que puede venir dañado.
 *
 * Navegador y Node, sin dependencias. En index.html va antes que todos los demás.
 */
(function (raiz) {
  'use strict';

  /** x dentro de [lo, hi]. */
  function acotar(x, lo, hi) {
    return x < lo ? lo : x > hi ? hi : x;
  }

  /** Los bytes de un ArrayBuffer o de cualquier vista suya, sin copiarlos. */
  function aBytes(datos) {
    if (datos instanceof Uint8Array) return datos;
    if (datos instanceof ArrayBuffer) return new Uint8Array(datos);
    if (ArrayBuffer.isView(datos)) return new Uint8Array(datos.buffer, datos.byteOffset, datos.byteLength);
    throw new TypeError('Se esperaba un ArrayBuffer o un Uint8Array');
  }

  /**
   * leerBytes(bytes) sobre un archivo que puede venir dañado: si el lector se sale de sus límites, el
   * error dice `mensaje` (lo que le pasa al archivo) en vez del fallo interno.
   */
  function leerArchivo(datos, leerBytes, mensaje) {
    const b = aBytes(datos);
    try {
      return leerBytes(b);
    } catch (e) {
      if (e instanceof RangeError || e instanceof TypeError) throw new Error(mensaje, { cause: e });
      throw e;
    }
  }

  const API = {
    acotar: acotar,
    aBytes: aBytes,
    leerArchivo: leerArchivo,
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.Comun = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
