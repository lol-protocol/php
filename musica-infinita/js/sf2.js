/*
 * Lector de SoundFont 2 y 3 (.sf2, .sf3): los bancos de muestras grabadas que usan los
 * reproductores MIDI de calidad (FluidSynth, TiMidity, los teclados). Con uno bueno
 * (GeneralUser GS, FluidR3_GM, Salamander Grand Piano...) el MIDI suena a instrumentos
 * reales en vez de a sintetizador.
 *
 * Función pura (navegador y Node): lee el archivo y responde qué muestras tocar, con qué
 * afinación, envolventes, LFO, filtro, paneo y bucle, para un banco, programa, nota y
 * velocidad. Quien las toca es sintetizador.js.
 *
 * Se implementan: rangos, muestra, bucle, afinación, atenuación, paneo, envolvente de volumen,
 * filtro, reverberación, clase exclusiva, el LFO de vibrato y el de modulación, la envolvente
 * de modulación (a la afinación y al filtro) y los moduladores explícitos del archivo con
 * cualquier fuente (velocidad, nota, controladores continuos, presión, rueda de tono, y la
 * salida de otro modulador), con sus cuatro curvas, polaridad y dirección. La aplicación no
 * genera controles MIDI: se evalúan con los de reposo (CONTROLES_EN_REPOSO), o con los que
 * pase quien llame a regiones(). De los moduladores por defecto de la norma se aplican el de
 * la velocidad (atenuación y filtro), la rueda de modulación y la presión (vibrato), el paneo
 * (CC10) y la expresión (CC11); no el volumen, la reverberación, el coro ni la rueda de tono.
 *
 * Además, las muestras izquierda y derecha enlazadas se separan a los lados si su zona no
 * trae paneo, y las muestras comprimidas en Ogg Vorbis (SoundFont 3, .sf3) se leen: hay que
 * decodificarlas antes de tocar (decodificar y precargar, que necesitan un AudioContext).
 *
 * El código vive en sf2-generadores.js, sf2-bytes.js, sf2-moduladores.js, sf2-lectura.js,
 * sf2-regiones.js y sf2-muestras.js; este archivo junta sus piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const sf2Generadores = enNode ? require('./sf2-generadores.js') : raiz.Sf2Generadores;
  const sf2Moduladores = enNode ? require('./sf2-moduladores.js') : raiz.Sf2Moduladores;
  const sf2Lectura = enNode ? require('./sf2-lectura.js') : raiz.Sf2Lectura;
  const sf2Regiones = enNode ? require('./sf2-regiones.js') : raiz.Sf2Regiones;
  const sf2Muestras = enNode ? require('./sf2-muestras.js') : raiz.Sf2Muestras;

  const API = {
    leer: sf2Lectura.leer,
    regiones: sf2Regiones.regiones,
    datosMuestra: sf2Muestras.datosMuestra,
    bufferDecodificado: sf2Muestras.bufferDecodificado,
    decodificar: sf2Muestras.decodificar,
    precargar: sf2Muestras.precargar,
    listaPresets: sf2Muestras.listaPresets,
    G: sf2Generadores.G,
    valorFuente: sf2Moduladores.valorFuente,
    CONTROLES_EN_REPOSO: sf2Moduladores.CONTROLES_EN_REPOSO,
    concava: sf2Moduladores.concava,
    convexa: sf2Moduladores.convexa,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.SoundFont = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
