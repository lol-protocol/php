/*
 * Almacenamiento en el navegador: IndexedDB para los MIDI y la SoundFont del usuario, y
 * localStorage para los ajustes. Nada sale del navegador. Solo navegador.
 *
 * El código vive en almacen-bd.js (IndexedDB) y almacen-local.js (localStorage); este archivo
 * junta sus piezas y expone la API de siempre.
 */
(function (raiz) {
  'use strict';

  const Local = raiz.AlmacenLocal;

  raiz.Almacen = Object.assign({ BD: raiz.AlmacenBd.BD }, Local);
})(window);
