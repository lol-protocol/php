/*
 * Codificador FLAC (sin pérdida) y escritor WAV, en JavaScript puro (navegador y Node).
 *
 * Sirve para guardar lo que suena: la grabación en vivo y la exportación de N minutos de
 * música. FLAC guarda exactamente las mismas muestras que un WAV, en cerca de la mitad
 * del espacio.
 *
 * Cada canal de cada bloque se guarda con el más corto de: constante, literal, predictor
 * fijo (órdenes 0 a 4) o predictor lineal (LPC de orden 4, 8 o 12, con ventana de Tukey,
 * Levinson-Durbin y coeficientes de 13 bits), con residuos en código de Rice y particiones.
 * La decorrelación estéreo (izquierda/lateral, derecha/lateral o medio/lateral) se elige
 * con los predictores fijos. El MD5 de STREAMINFO va calculado, así que `flac -t` y ffmpeg
 * pueden verificar el archivo.
 *
 * El código vive en flac-bits.js, flac-hash.js, flac-rice.js, flac-lpc.js, flac-subtrama.js,
 * flac-codificador.js y flac-wav.js; este archivo junta sus piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const flacBits = enNode ? require('./flac-bits.js') : raiz.FlacBits;
  const flacHash = enNode ? require('./flac-hash.js') : raiz.FlacHash;
  const flacCodificador = enNode ? require('./flac-codificador.js') : raiz.FlacCodificador;
  const flacWav = enNode ? require('./flac-wav.js') : raiz.FlacWav;

  const API = {
    CodificadorFlac: flacCodificador.CodificadorFlac,
    codificar: flacCodificador.codificar,
    unir: flacBits.unir,
    wav: flacWav.wav,
    cabeceraWav: flacWav.cabeceraWav,
    pcm: flacWav.pcm,
    md5: flacHash.md5,
    crc8: flacHash.crc8,
    crc16: flacHash.crc16,
    TAM_BLOQUE: flacCodificador.TAM_BLOQUE,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Flac = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
