/*
 * Grabación en vivo a FLAC y exportación de N minutos (FLAC, WAV o MIDI). Solo navegador.
 *
 * Exportador.crear(app) recibe lo que necesita de la aplicación (el estado, el generador,
 * los avisos…) y devuelve las acciones. El audio se calcula por tramos con
 * OfflineAudioContext (ver planificador.js) y se codifica a medida con flac.js.
 *
 * El código vive en exportar-grabacion.js y exportar-archivo.js; este archivo junta sus acciones.
 */
(function (raiz) {
  'use strict';

  function crear(app) {
    return Object.assign({}, raiz.ExportarGrabacion.crear(app), raiz.ExportarArchivo.crear(app));
  }

  raiz.Exportador = { crear: crear };
})(window);
