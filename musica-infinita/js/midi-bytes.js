/*
 * MIDI: lectura de bytes y cabeceras, y el tempo por omisión.
 *
 * Navegador y Node. midi.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  const TEMPO_POR_OMISION = 500000; // microsegundos por negra: 120 bpm

  function aBytes(datos) {
    if (datos instanceof Uint8Array) return datos;
    if (datos instanceof ArrayBuffer) return new Uint8Array(datos);
    if (ArrayBuffer.isView(datos)) return new Uint8Array(datos.buffer, datos.byteOffset, datos.byteLength);
    throw new TypeError('Se esperaba un ArrayBuffer o un Uint8Array');
  }

  function texto(b, desde, largo) {
    let s = '';
    for (let i = 0; i < largo; i++) s += String.fromCharCode(b[desde + i]);
    return s;
  }

  // Texto de un meta-evento: casi siempre Latin-1 o UTF-8. Si es UTF-8 válido, se lee así.
  function textoMeta(datos) {
    try {
      if (typeof TextDecoder !== 'undefined') {
        return new TextDecoder('utf-8', { fatal: true }).decode(datos);
      }
    } catch (e) {
      // no era UTF-8: se lee como Latin-1
    }
    let s = '';
    for (let i = 0; i < datos.length; i++) s += String.fromCharCode(datos[i]);
    return s;
  }

  function Lector(bytes, pos, fin) {
    this.b = bytes;
    this.pos = pos;
    this.fin = fin;
  }

  Lector.prototype.u8 = function () {
    if (this.pos >= this.fin) throw new Error('MIDI truncado');
    return this.b[this.pos++];
  };

  Lector.prototype.vlq = function () {
    let v = 0;
    for (let i = 0; i < 4; i++) {
      const c = this.u8();
      v = (v << 7) | (c & 0x7f);
      if (!(c & 0x80)) return v;
    }
    throw new Error('Número de largo variable inválido');
  };

  Lector.prototype.trozo = function (n) {
    if (this.pos + n > this.fin) throw new Error('MIDI truncado');
    const t = this.b.subarray(this.pos, this.pos + n);
    this.pos += n;
    return t;
  };

  function buscarTexto(b, s) {
    outer: for (let i = 0; i + s.length <= b.length; i++) {
      for (let j = 0; j < s.length; j++) if (b[i + j] !== s.charCodeAt(j)) continue outer;
      return i;
    }
    return -1;
  }

  function u16(b, i) {
    return (b[i] << 8) | b[i + 1];
  }

  function u32(b, i) {
    return ((b[i] << 24) >>> 0) + ((b[i + 1] << 16) | (b[i + 2] << 8) | b[i + 3]);
  }

  const API = {
    TEMPO_POR_OMISION: TEMPO_POR_OMISION,
    Lector: Lector,
    aBytes: aBytes,
    texto: texto,
    textoMeta: textoMeta,
    buscarTexto: buscarTexto,
    u16: u16,
    u32: u32,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.MidiBytes = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
