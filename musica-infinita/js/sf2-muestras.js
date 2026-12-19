/*
 * SoundFont: Datos de muestra, decodificación de SoundFont 3 (Ogg Vorbis) y lista de presets.
 *
 * Navegador y Node. sf2.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;

  /** Datos de una muestra PCM en Float32 (-1..1), desde su inicio hasta su fin. Con caché. */
  function datosMuestra(sf, indice, inicio, fin) {
    if (!sf.datos16) throw new Error('Esta SoundFont es de muestras comprimidas: usa decodificar() y bufferDecodificado()');
    const clave = indice + ':' + inicio + ':' + fin;
    let r = sf._cache.get(clave);
    if (r) return r;
    const a = Math.max(0, inicio);
    const z = Math.min(sf.datos16.length, Math.max(a + 1, fin));
    r = new Float32Array(z - a);
    if (sf.datos24) {
      for (let i = 0; i < r.length; i++) r[i] = (sf.datos16[a + i] * 256 + sf.datos24[a + i]) / 8388608;
    } else {
      for (let i = 0; i < r.length; i++) r[i] = sf.datos16[a + i] / 32768;
    }
    sf._cache.set(clave, r);
    return r;
  }

  /** AudioBuffer ya decodificado de una muestra comprimida, o undefined si falta decodificarla. */
  function bufferDecodificado(sf, indice) {
    return sf._decod.get(indice);
  }

  /** Decodifica una muestra comprimida con el AudioContext dado. Una sola vez por muestra. */
  function decodificar(sf, indice, ctx) {
    if (sf._decod.has(indice)) return Promise.resolve(sf._decod.get(indice));
    if (sf._pendientes.has(indice)) return sf._pendientes.get(indice);
    const m = sf.muestras[indice];
    // decodeAudioData se queda con el ArrayBuffer: se le pasa una copia
    const copia = sf.crudo.slice(m.inicio, m.fin).buffer;
    const p = ctx.decodeAudioData(copia).then(function (buf) {
      sf._decod.set(indice, buf);
      sf._pendientes.delete(indice);
      return buf;
    }, function (e) {
      sf._pendientes.delete(indice);
      throw e;
    });
    sf._pendientes.set(indice, p);
    return p;
  }

  /** Decodifica las muestras comprimidas que necesitan estas regiones. Promesa de todas. */
  function precargar(sf, regs, ctx) {
    const ps = [];
    for (const r of regs) if (r.comprimida && !sf._decod.has(r.muestra)) ps.push(decodificar(sf, r.muestra, ctx));
    return Promise.all(ps);
  }

  function listaPresets(sf) {
    return Array.from(sf.presets.values())
      .map(function (p) { return { banco: p.banco, programa: p.programa, nombre: p.nombre, regiones: p.regiones.length }; })
      .sort(function (a, c) { return a.banco - c.banco || a.programa - c.programa; });
  }

  const API = {
    datosMuestra: datosMuestra,
    bufferDecodificado: bufferDecodificado,
    decodificar: decodificar,
    precargar: precargar,
    listaPresets: listaPresets,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Sf2Muestras = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
