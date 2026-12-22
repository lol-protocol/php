/*
 * El texto del glosario: las mismas funciones que textos.py. JavaScript no tiene el plegado completo de Unicode: aquí
 * se cubren las diferencias que importan a los datos (ß → ss, la sigma final ς → σ).
 */
(function (M) {
  'use strict';

  // Forma para comparar términos: sin tildes ni diacríticos, en minúsculas y con espacios simples.
  function normalizar(texto) {
    var s = texto.toLowerCase().replace(/ß/g, 'ss').replace(/ς/g, 'σ');
    s = s.normalize('NFD').replace(/\p{Mn}/gu, '').normalize('NFC');
    return s.split(/\s+/u).filter(Boolean).join(' ');
  }

  /*
   * Huella de un término del glosario (FNV-1a de 32 bits, en hexadecimal): la misma que `huella` de textos.py. Cambia si
   * cambia el término, su idioma, su causa o su confianza, y hace caducar una revisión cuando el dato cambia.
   */
  function huella(termino, idioma, causaId, confianza) {
    var bytes = new TextEncoder().encode(termino + '|' + idioma + '|' + causaId + '|' + confianza);
    var h = 0x811c9dc5;
    for (var i = 0; i < bytes.length; i++) h = Math.imul(h ^ bytes[i], 0x01000193) >>> 0;
    return ('00000000' + h.toString(16)).slice(-8);
  }

  M.texto = { normalizar: normalizar, huella: huella };
})(typeof module === 'object' && module.exports ? require('./registro.js') : (globalThis.MortalidadModulos = globalThis.MortalidadModulos || {}));
