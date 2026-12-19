/*
 * FLAC: CRC-8, CRC-16 y MD5 (el MD5 va en STREAMINFO).
 *
 * Navegador y Node. flac.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  const TABLA_CRC8 = new Uint8Array(256);

  const TABLA_CRC16 = new Uint16Array(256);
  for (let i = 0; i < 256; i++) {
    let c = i;
    for (let k = 0; k < 8; k++) c = c & 0x80 ? ((c << 1) ^ 0x07) & 0xff : (c << 1) & 0xff;
    TABLA_CRC8[i] = c;
    let d = i << 8;
    for (let k = 0; k < 8; k++) d = d & 0x8000 ? ((d << 1) ^ 0x8005) & 0xffff : (d << 1) & 0xffff;
    TABLA_CRC16[i] = d;
  }

  function crc8(b, desde, hasta) {
    let c = 0;
    for (let i = desde; i < hasta; i++) c = TABLA_CRC8[c ^ b[i]];
    return c;
  }

  function crc16(b, desde, hasta) {
    let c = 0;
    for (let i = desde; i < hasta; i++) c = ((c << 8) ^ TABLA_CRC16[(c >> 8) ^ b[i]]) & 0xffff;
    return c;
  }

  // MD5 incremental (RFC 1321).
  const MD5_S = [7, 12, 17, 22, 7, 12, 17, 22, 7, 12, 17, 22, 7, 12, 17, 22, 5, 9, 14, 20, 5, 9, 14, 20, 5, 9, 14, 20, 5, 9, 14, 20, 4, 11, 16, 23, 4, 11, 16, 23, 4, 11, 16, 23, 4, 11, 16, 23, 6, 10, 15, 21, 6, 10, 15, 21, 6, 10, 15, 21, 6, 10, 15, 21];

  const MD5_K = new Int32Array(64);
  for (let i = 0; i < 64; i++) MD5_K[i] = Math.floor(Math.abs(Math.sin(i + 1)) * 4294967296) | 0;

  function Md5() {
    this.h = new Int32Array([0x67452301, 0xefcdab89 | 0, 0x98badcfe | 0, 0x10325476]);
    this.bloque = new Uint8Array(64);
    this.n = 0; // bytes en el bloque
    this.total = 0;
    this.w = new Int32Array(16);
  }

  Md5.prototype.procesar = function (b) {
    const w = this.w;
    for (let i = 0; i < 16; i++) w[i] = b[i * 4] | (b[i * 4 + 1] << 8) | (b[i * 4 + 2] << 16) | (b[i * 4 + 3] << 24);
    let a = this.h[0];
    let bb = this.h[1];
    let c = this.h[2];
    let d = this.h[3];
    for (let i = 0; i < 64; i++) {
      let f;
      let g;
      if (i < 16) {
        f = (bb & c) | (~bb & d);
        g = i;
      } else if (i < 32) {
        f = (d & bb) | (~d & c);
        g = (5 * i + 1) & 15;
      } else if (i < 48) {
        f = bb ^ c ^ d;
        g = (3 * i + 5) & 15;
      } else {
        f = c ^ (bb | ~d);
        g = (7 * i) & 15;
      }
      const tmp = d;
      d = c;
      c = bb;
      const x = (a + f + MD5_K[i] + w[g]) | 0;
      bb = (bb + ((x << MD5_S[i]) | (x >>> (32 - MD5_S[i])))) | 0;
      a = tmp;
    }
    this.h[0] = (this.h[0] + a) | 0;
    this.h[1] = (this.h[1] + bb) | 0;
    this.h[2] = (this.h[2] + c) | 0;
    this.h[3] = (this.h[3] + d) | 0;
  };

  Md5.prototype.byte = function (v) {
    this.bloque[this.n++] = v;
    this.total++;
    if (this.n === 64) {
      this.procesar(this.bloque);
      this.n = 0;
    }
  };

  Md5.prototype.actualizar = function (bytes) {
    let i = 0;
    while (i < bytes.length && this.n !== 0) this.byte(bytes[i++]);
    // bloques enteros sin copiar byte a byte
    for (; i + 64 <= bytes.length; i += 64) {
      this.procesar(bytes.subarray(i, i + 64));
      this.total += 64;
    }
    while (i < bytes.length) this.byte(bytes[i++]);
  };

  Md5.prototype.final = function () {
    const bits = this.total * 8;
    this.byte(0x80);
    while (this.n !== 56) this.byte(0);
    const lo = bits >>> 0;
    const hi = Math.floor(bits / 4294967296) >>> 0;
    for (let i = 0; i < 4; i++) this.byte((lo >>> (8 * i)) & 0xff);
    for (let i = 0; i < 4; i++) this.byte((hi >>> (8 * i)) & 0xff);
    const out = new Uint8Array(16);
    for (let i = 0; i < 4; i++) for (let k = 0; k < 4; k++) out[i * 4 + k] = (this.h[i] >>> (8 * k)) & 0xff;
    return out;
  };

  function md5(bytes) {
    const m = new Md5();
    m.actualizar(bytes);
    return m.final();
  }

  const API = {
    md5: md5,
    crc8: crc8,
    crc16: crc16,
    Md5: Md5,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.FlacHash = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
