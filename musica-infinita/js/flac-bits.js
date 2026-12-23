/*
 * FLAC: Escritor de bits y unión de partes de bytes.
 *
 * Navegador y Node. flac.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  function Bits(capacidad) {
    this.buf = new Uint8Array(capacidad || 65536);
    this.pos = 0; // bytes completos
    this.acc = 0; // bits pendientes
    this.nacc = 0;
  }

  Bits.prototype.asegurar = function (n) {
    if (this.pos + n <= this.buf.length) return;
    let cap = this.buf.length * 2;
    while (cap < this.pos + n) cap *= 2;
    const nb = new Uint8Array(cap);
    nb.set(this.buf.subarray(0, this.pos));
    this.buf = nb;
  };

  /** Escribe los n bits bajos de v (n <= 24). */
  Bits.prototype.escribir = function (v, n) {
    if (n > 24) {
      this.escribir(Math.floor(v / 16777216) & ((1 << (n - 24)) - 1), n - 24);
      this.escribir(v & 0xffffff, 24);
      return;
    }
    this.acc = (this.acc << n) | (v & ((1 << n) - 1));
    this.nacc += n;
    if (this.nacc >= 8) {
      this.asegurar(4);
      while (this.nacc >= 8) {
        this.nacc -= 8;
        this.buf[this.pos++] = (this.acc >>> this.nacc) & 0xff;
      }
      this.acc &= (1 << this.nacc) - 1;
    }
  };

  Bits.prototype.ceros = function (n) {
    while (n >= 24) {
      this.escribir(0, 24);
      n -= 24;
    }
    if (n > 0) this.escribir(0, n);
  };

  Bits.prototype.alinear = function () {
    if (this.nacc > 0) this.escribir(0, 8 - this.nacc);
  };

  Bits.prototype.bytes = function () {
    return this.buf.subarray(0, this.pos);
  };

  function unir(partes) {
    let n = 0;
    for (const p of partes) n += p.length;
    const out = new Uint8Array(n);
    let k = 0;
    for (const p of partes) {
      out.set(p, k);
      k += p.length;
    }
    return out;
  }

  /** Comprueba que haya al menos un canal de audio: sin él, los errores de más adentro no dicen nada. */
  function exigirCanales(canales) {
    if (!Array.isArray(canales) || !canales.length) throw new TypeError('Se esperaba al menos un canal de audio');
  }

  const API = {
    exigirCanales: exigirCanales,
    unir: unir,
    Bits: Bits,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.FlacBits = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
