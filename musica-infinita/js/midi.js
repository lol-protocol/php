/*
 * Lectura y escritura de archivos MIDI estándar (SMF, formatos 0, 1 y 2).
 *
 * Funciones puras: no tocan el DOM ni Web Audio, así que corren igual en el navegador
 * (se cargan como <script>) y en Node (require).
 *
 * leer(bytes) devuelve las notas ya emparejadas (encendido con su apagado), con su
 * inicio y duración en ticks, en pulsos (negras) y en segundos según el mapa de tempos,
 * y además los tempos, los compases, el programa (instrumento GM) de cada canal y el
 * nombre de cada pista.
 *
 * escribir(cancion) arma un SMF de formato 1 a partir de pistas de notas: sirve para
 * exportar la música generada y para las pruebas (ida y vuelta).
 *
 * El código vive en midi-bytes.js, midi-pista.js, midi-lectura.js y midi-escritura.js; este archivo
 * junta sus piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const midiBytes = enNode ? require('./midi-bytes.js') : raiz.MidiBytes;
  const midiLectura = enNode ? require('./midi-lectura.js') : raiz.MidiLectura;
  const midiEscritura = enNode ? require('./midi-escritura.js') : raiz.MidiEscritura;

  const API = {
    leer: midiLectura.leer,
    escribir: midiEscritura.escribir,
    TEMPO_POR_OMISION: midiBytes.TEMPO_POR_OMISION,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.MidiArchivo = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
