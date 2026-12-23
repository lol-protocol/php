/*
 * FLAC: Escritor WAV PCM.
 *
 * Navegador y Node. flac.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { exigirCanales, unir } = enNode ? require('./flac-bits.js') : raiz.FlacBits;

  /** Cabecera WAV PCM para nMuestras por canal (se puede escribir antes que los datos). */
  function cabeceraWav(nc, frecuencia, bits, nMuestras) {
    const bm = bits / 8;
    const datos = nMuestras * nc * bm;
    const out = new Uint8Array(44);
    const dv = new DataView(out.buffer);
    const s = function (p, t) { for (let i = 0; i < 4; i++) out[p + i] = t.charCodeAt(i); };
    s(0, 'RIFF');
    dv.setUint32(4, 36 + datos, true);
    s(8, 'WAVE');
    s(12, 'fmt ');
    dv.setUint32(16, 16, true);
    dv.setUint16(20, 1, true);
    dv.setUint16(22, nc, true);
    dv.setUint32(24, frecuencia, true);
    dv.setUint32(28, frecuencia * nc * bm, true);
    dv.setUint16(32, nc * bm, true);
    dv.setUint16(34, bits, true);
    s(36, 'data');
    dv.setUint32(40, datos, true);
    return out;
  }

  /** Muestras PCM intercaladas en little-endian (16 o 24 bits) de canales en coma flotante. */
  function pcm(canales, bits) {
    const nc = canales.length;
    const n = canales[0].length;
    const bm = bits / 8;
    const out = new Uint8Array(n * nc * bm);
    const escala = bits === 24 ? 8388607 : 32767;
    let p = 0;
    for (let i = 0; i < n; i++) {
      for (let c = 0; c < nc; c++) {
        let v = Math.round(canales[c][i] * escala);
        v = v > escala ? escala : v < -escala - 1 ? -escala - 1 : v;
        out[p++] = v & 0xff;
        out[p++] = (v >> 8) & 0xff;
        if (bm === 3) out[p++] = (v >> 16) & 0xff;
      }
    }
    return out;
  }

  /** WAV PCM de 16 o 24 bits, de una vez. */
  function wav(canales, frecuencia, bits) {
    exigirCanales(canales);
    bits = bits === 24 ? 24 : 16;
    return unir([cabeceraWav(canales.length, frecuencia, bits, canales[0].length), pcm(canales, bits)]);
  }

  const API = {
    wav: wav,
    cabeceraWav: cabeceraWav,
    pcm: pcm,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.FlacWav = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
