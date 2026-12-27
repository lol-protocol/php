/*
 * Lo que usan varios módulos sin relación entre sí: acotar un número, limpiar un texto, el canal de la
 * batería, pasar a bytes y leer un archivo que puede venir dañado.
 *
 * Navegador y Node, sin dependencias. En index.html va antes que todos los demás.
 */
(function (raiz) {
  'use strict';

  /** Canal MIDI de la batería: el 10 de General MIDI, contado desde 0. */
  const CANAL_BATERIA = 9;

  // La batería General MIDI repite algunos golpes: se tocan con el muestreo del que se parecen.
  const GOLPE_EQUIVALENTE = { 35: 36, 44: 42, 40: 38 };

  /** La nota de batería con la que se toca `nota`. */
  function golpeEquivalente(nota) {
    return GOLPE_EQUIVALENTE[nota] || nota;
  }

  /** x dentro de [lo, hi]. */
  function acotar(x, lo, hi) {
    return x < lo ? lo : x > hi ? hi : x;
  }

  /**
   * Un texto que viene de fuera, listo para mostrar en la interfaz: sin caracteres de control ni < >,
   * recortado a `max` letras; si queda vacío, `porOmision`.
   */
  function limpiarTexto(s, max, porOmision) {
    // eslint-disable-next-line no-control-regex
    const t = String(s == null ? '' : s).replace(/[\u0000-\u001f<>]/g, '').trim().slice(0, max);
    return t || porOmision || '';
  }

  /** Los bytes de un ArrayBuffer o de cualquier vista suya, sin copiarlos. */
  function aBytes(datos) {
    if (datos instanceof Uint8Array) return datos;
    if (datos instanceof ArrayBuffer) return new Uint8Array(datos);
    if (ArrayBuffer.isView(datos)) return new Uint8Array(datos.buffer, datos.byteOffset, datos.byteLength);
    throw new TypeError('Se esperaba un ArrayBuffer o un Uint8Array');
  }

  /** Un ArrayBuffer propio con solo los bytes de esa vista: lo que se guarda en IndexedDB. */
  function copiaBuffer(b) {
    return b.buffer.slice(b.byteOffset, b.byteOffset + b.byteLength);
  }

  /** ¿Es una clave de pista de melodía? «pista:canal», o «todas». */
  function esClaveDePista(s) {
    return typeof s === 'string' && (s === 'todas' || /^\d{1,4}:\d{1,2}$/.test(s));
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
    CANAL_BATERIA: CANAL_BATERIA,
    golpeEquivalente: golpeEquivalente,
    acotar: acotar,
    limpiarTexto: limpiarTexto,
    aBytes: aBytes,
    copiaBuffer: copiaBuffer,
    esClaveDePista: esClaveDePista,
    leerArchivo: leerArchivo,
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.Comun = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
