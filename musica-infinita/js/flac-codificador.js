/*
 * FLAC: El codificador FLAC: bloques, decorrelación estéreo, cabeceras y STREAMINFO.
 *
 * Navegador y Node. flac.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { Bits, exigirCanales, unir } = enNode ? require('./flac-bits.js') : raiz.FlacBits;
  const { crc8, crc16, Md5 } = enNode ? require('./flac-hash.js') : raiz.FlacHash;
  const { mejorOrden } = enNode ? require('./flac-rice.js') : raiz.FlacRice;
  const { escribirSubtrama, utf8Numero, CODIGO_FRECUENCIA, CODIGO_BITS } = enNode ? require('./flac-subtrama.js') : raiz.FlacSubtrama;

  const TAM_BLOQUE = 4096;

  /**
   * opciones: {frecuencia: 48000, canales: 2, bits: 16 | 24, etiquetas: {TITLE: '...'}}
   * agregar([Float32Array, Float32Array]) tantas veces como haga falta; terminar() da
   * un arreglo de Uint8Array (las partes del archivo, para new Blob(partes)).
   */
  function CodificadorFlac(opciones) {
    opciones = opciones || {};
    this.frecuencia = opciones.frecuencia || 48000;
    this.canales = opciones.canales || 2;
    this.bits = opciones.bits === 24 ? 24 : 16;
    this.etiquetas = opciones.etiquetas || {};
    this.tramperia = opciones.dither == null ? this.bits === 16 : !!opciones.dither;
    this.bloque = [];
    for (let c = 0; c < this.canales; c++) this.bloque.push(new Int32Array(TAM_BLOQUE));
    this.lleno = 0;
    this.numTrama = 0;
    this.totalMuestras = 0;
    this.tramas = [];
    this.minTrama = Infinity;
    this.maxTrama = 0;
    this.md5 = new Md5();
    this.bytesMuestra = this.bits / 8;
    this.tmp = new Int32Array(TAM_BLOQUE);
    this.u = new Uint32Array(TAM_BLOQUE);
    this.derivados = [new Int32Array(TAM_BLOQUE), new Int32Array(TAM_BLOQUE)];
    this.semillaDither = 22222;
  }

  CodificadorFlac.prototype.azar = function () {
    this.semillaDither = (Math.imul(this.semillaDither, 1103515245) + 12345) >>> 0;
    return this.semillaDither / 4294967296;
  };

  /** Agrega muestras en coma flotante (-1..1), una Float32Array por canal. */
  CodificadorFlac.prototype.agregar = function (canales) {
    const n = canales[0].length;
    const escala = this.bits === 24 ? 8388607 : 32767;
    const min = -escala - 1;
    for (let i = 0; i < n; i++) {
      for (let c = 0; c < this.canales; c++) {
        let v = (canales[c] || canales[0])[i] * escala;
        if (this.tramperia) v += this.azar() - this.azar(); // dither triangular de 1 LSB
        v = Math.round(v);
        this.bloque[c][this.lleno] = v > escala ? escala : v < min ? min : v;
      }
      this.lleno++;
      if (this.lleno === TAM_BLOQUE) this.vaciar();
    }
  };

  /** Agrega muestras enteras ya cuantizadas (para pruebas). */
  CodificadorFlac.prototype.agregarEnteros = function (canales) {
    const n = canales[0].length;
    for (let i = 0; i < n; i++) {
      for (let c = 0; c < this.canales; c++) this.bloque[c][this.lleno] = canales[c][i];
      this.lleno++;
      if (this.lleno === TAM_BLOQUE) this.vaciar();
    }
  };

  /** Las muestras del bloque intercaladas, en little-endian con signo: lo que se resume en el MD5 del archivo. */
  CodificadorFlac.prototype.muestrasCrudas = function (n) {
    const bm = this.bytesMuestra;
    const crudo = new Uint8Array(n * this.canales * bm);
    let k = 0;
    for (let i = 0; i < n; i++) {
      for (let c = 0; c < this.canales; c++) {
        const v = this.bloque[c][i];
        crudo[k++] = v & 0xff;
        crudo[k++] = (v >> 8) & 0xff;
        if (bm === 3) crudo[k++] = (v >> 16) & 0xff;
      }
    }
    return crudo;
  };

  /**
   * Elige cómo guardar los canales del bloque. En estéreo prueba izquierda/derecha, izquierda/lado,
   * lado/derecha y medio/lado, y se queda con la que menos estima que ocupa. Devuelve el código de
   * asignación de canales de la cabecera y las subtramas [muestras, bits] que lo siguen.
   */
  CodificadorFlac.prototype.elegirAsignacion = function (n) {
    const bps = this.bits;
    if (this.canales !== 2) return { asignacion: this.canales - 1, subtramas: this.bloque.map(function (x) { return [x, bps]; }) };
    const L = this.bloque[0];
    const R = this.bloque[1];
    const M = this.derivados[0];
    const S = this.derivados[1];
    for (let i = 0; i < n; i++) {
      M[i] = (L[i] + R[i]) >> 1;
      S[i] = L[i] - R[i];
    }
    const eL = mejorOrden(L, n, this.tmp).estimacion;
    const eR = mejorOrden(R, n, this.tmp).estimacion;
    const eM = mejorOrden(M, n, this.tmp).estimacion;
    const eS = mejorOrden(S, n, this.tmp).estimacion;
    const opciones = [
      { a: 1, costo: eL + eR, s: [[L, bps], [R, bps]] },
      { a: 8, costo: eL + eS, s: [[L, bps], [S, bps + 1]] },
      { a: 9, costo: eS + eR, s: [[S, bps + 1], [R, bps]] },
      { a: 10, costo: eM + eS, s: [[M, bps], [S, bps + 1]] },
    ];
    opciones.sort(function (x, y) { return x.costo - y.costo; });
    return { asignacion: opciones[0].a, subtramas: opciones[0].s };
  };

  /** Escribe la cabecera de una trama (sincronía, tamaño de bloque, frecuencia, canales, bits y número) con su CRC-8. */
  CodificadorFlac.prototype.escribirCabeceraTrama = function (w, n, asignacion) {
    w.escribir(0x3ffe, 14); // sincronía
    w.escribir(0, 1);
    w.escribir(0, 1); // bloques de tamaño fijo
    const codBloque = n === TAM_BLOQUE ? 12 : n <= 256 ? 6 : 7;
    w.escribir(codBloque, 4);
    w.escribir(CODIGO_FRECUENCIA[this.frecuencia] || 0, 4);
    w.escribir(asignacion, 4);
    w.escribir(CODIGO_BITS[this.bits] || 0, 3);
    w.escribir(0, 1);
    utf8Numero(w, this.numTrama);
    if (codBloque === 6) w.escribir(n - 1, 8);
    else if (codBloque === 7) w.escribir(n - 1, 16);
    w.escribir(crc8(w.buf, 0, w.pos), 8);
  };

  /** Codifica el bloque lleno como una trama y lo guarda; no hace nada si está vacío. */
  CodificadorFlac.prototype.vaciar = function () {
    const n = this.lleno;
    if (!n) return;
    this.md5.actualizar(this.muestrasCrudas(n));

    const w = new Bits(n * this.canales * this.bytesMuestra + 64);
    const { asignacion, subtramas } = this.elegirAsignacion(n);
    this.escribirCabeceraTrama(w, n, asignacion);
    for (const st of subtramas) escribirSubtrama(w, st[0], n, st[1], this.tmp, this.u);
    w.alinear();
    const c16 = crc16(w.buf, 0, w.pos);
    w.escribir(c16 >> 8, 8);
    w.escribir(c16 & 0xff, 8);
    const trama = w.bytes().slice();
    this.tramas.push(trama);
    if (trama.length < this.minTrama) this.minTrama = trama.length;
    if (trama.length > this.maxTrama) this.maxTrama = trama.length;
    this.numTrama++;
    this.totalMuestras += n;
    this.lleno = 0;
  };

  CodificadorFlac.prototype.terminar = function () {
    this.vaciar();
    const md5f = this.md5.final();
    const cab = new Bits(256);
    cab.escribir(0x664c, 16); // "fL"
    cab.escribir(0x6143, 16); // "aC"
    const claves = Object.keys(this.etiquetas);
    const hayComentarios = claves.length > 0;
    // STREAMINFO
    cab.escribir(hayComentarios ? 0 : 1, 1);
    cab.escribir(0, 7);
    cab.escribir(34, 24);
    const varias = this.numTrama > 1;
    cab.escribir(varias ? TAM_BLOQUE : this.totalMuestras || TAM_BLOQUE, 16);
    cab.escribir(varias ? TAM_BLOQUE : this.totalMuestras || TAM_BLOQUE, 16);
    cab.escribir(this.numTrama ? this.minTrama : 0, 24);
    cab.escribir(this.maxTrama, 24);
    cab.escribir(this.frecuencia, 20);
    cab.escribir(this.canales - 1, 3);
    cab.escribir(this.bits - 1, 5);
    cab.escribir(Math.floor(this.totalMuestras / 4294967296) & 0xf, 4);
    cab.escribir(this.totalMuestras >>> 16, 16);
    cab.escribir(this.totalMuestras & 0xffff, 16);
    for (let i = 0; i < 16; i++) cab.escribir(md5f[i], 8);
    if (hayComentarios) {
      const enc = typeof TextEncoder !== 'undefined' ? new TextEncoder() : null;
      const utf = function (s) {
        if (enc) return enc.encode(s);
        return Uint8Array.from(Buffer.from(s, 'utf8'));
      };
      const vendedor = utf('musica-infinita');
      const comentarios = claves.map(function (k) { return utf(k + '=' + String(this.etiquetas[k])); }, this);
      let largo = 4 + vendedor.length + 4;
      for (const c of comentarios) largo += 4 + c.length;
      cab.escribir(1, 1);
      cab.escribir(4, 7);
      cab.escribir(largo, 24);
      const le32 = function (v) {
        for (let i = 0; i < 4; i++) cab.escribir((v >>> (8 * i)) & 0xff, 8);
      };
      le32(vendedor.length);
      for (const x of vendedor) cab.escribir(x, 8);
      le32(comentarios.length);
      for (const c of comentarios) {
        le32(c.length);
        for (const x of c) cab.escribir(x, 8);
      }
    }
    const partes = [cab.bytes().slice()].concat(this.tramas);
    this.tramas = [];
    return partes;
  };

  CodificadorFlac.prototype.duracion = function () {
    return (this.totalMuestras + this.lleno) / this.frecuencia;
  };

  /** Codifica de una vez: canales = [Float32Array, ...]. Devuelve un Uint8Array. */
  function codificar(canales, opciones) {
    exigirCanales(canales);
    const c = new CodificadorFlac(Object.assign({ canales: canales.length }, opciones));
    c.agregar(canales);
    return unir(c.terminar());
  }

  const API = {
    CodificadorFlac: CodificadorFlac,
    codificar: codificar,
    TAM_BLOQUE: TAM_BLOQUE,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.FlacCodificador = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
