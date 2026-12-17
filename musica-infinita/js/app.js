/*
 * La aplicación: une la biblioteca (ejemplos y MIDI propios guardados en IndexedDB), el
 * generador, el sintetizador y la visualización. Grabar y exportar viven en exportar.js, el
 * almacenamiento del navegador en almacen.js y la planificación pura en planificador.js.
 *
 * Solo navegador. Se carga después de los demás scripts.
 */
(function () {
  'use strict';

  const App = window.AppMusica;

  // para las pruebas en el navegador
  window.MusicaInfinita = { estado: App.estado, exportarAudio: App.exportarAudio, siguienteSeccion: App.siguienteSeccion, cargarArchivos: App.cargarArchivos, configuracionActual: App.configuracionActual, aplicarConfiguracion: App.aplicarConfiguracion, tocarMidi: App.tocarMidi };

  document.addEventListener('DOMContentLoaded', App.iniciarInterfaz);
})();
