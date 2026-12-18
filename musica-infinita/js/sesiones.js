/*
 * Sesiones: favoritos, historial, listas de reproducción y la exportación e importación de
 * la biblioteca con su configuración. Lógica pura (navegador y Node): no toca el DOM ni el
 * almacenamiento; panel-sesiones.js la usa y almacen.js guarda lo que sale de aquí.
 *
 * Qué es cada cosa:
 *   - Favorito: una semilla con los ajustes del compositor y las canciones que estaban en
 *     uso. Tocarlo reproduce la música desde el principio, igual que la primera vez, siempre
 *     que las canciones sigan en la biblioteca y el compositor sea de la misma versión.
 *   - Historial: lo que sonó, agrupado por «corrida» (una semilla con su configuración). Se
 *     puede volver a escuchar una corrida desde el principio o guardarla como favorita. Si
 *     se movieron los controles mientras sonaba, la corrida queda marcada como «con cambios
 *     en vivo»: ya no sale de su semilla sola.
 *   - Lista de reproducción: favoritos (cada uno unos minutos) y MIDI «tal cual», en orden o
 *     al azar, con o sin repetición.
 *   - Sesión exportada: un JSON con los ajustes, los favoritos, las listas, los ajustes
 *     propios de la MilkDrop y la lista de canciones (con sus bytes, si se pide).
 *
 * El código vive en sesiones-saneado.js, sesiones-favoritos.js, sesiones-historial.js,
 * sesiones-listas.js y sesiones-archivo.js; este archivo junta sus piezas y expone la API
 * pública de siempre.
 *
 * Todo lo que viene de fuera (un archivo importado, lo guardado en el navegador) se sanea:
 * los números se recortan a sus rangos, los textos se acotan y lo inválido se descarta.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const sesionesSaneado = enNode ? require('./sesiones-saneado.js') : raiz.SesionesSaneado;
  const sesionesFavoritos = enNode ? require('./sesiones-favoritos.js') : raiz.SesionesFavoritos;
  const sesionesHistorial = enNode ? require('./sesiones-historial.js') : raiz.SesionesHistorial;
  const sesionesListas = enNode ? require('./sesiones-listas.js') : raiz.SesionesListas;
  const sesionesArchivo = enNode ? require('./sesiones-archivo.js') : raiz.SesionesArchivo;

  const API = {
    VERSION_FORMATO: sesionesSaneado.VERSION_FORMATO,
    FORMATO: sesionesSaneado.FORMATO,
    GENERACION: sesionesSaneado.GENERACION,
    MAX: sesionesSaneado.MAX,
    sanearAjustes: sesionesSaneado.sanearAjustes,
    sanearAjustesApp: sesionesSaneado.sanearAjustesApp,
    mismaConfiguracion: sesionesSaneado.mismaConfiguracion,
    sanearPistas: sesionesSaneado.sanearPistas,
    nuevoId: sesionesSaneado.nuevoId,
    validarFavorito: sesionesFavoritos.validarFavorito,
    crearFavorito: sesionesFavoritos.crearFavorito,
    agregarFavorito: sesionesFavoritos.agregarFavorito,
    renombrarFavorito: sesionesFavoritos.renombrarFavorito,
    quitarFavorito: sesionesFavoritos.quitarFavorito,
    registrarSeccion: sesionesHistorial.registrarSeccion,
    validarCorrida: sesionesHistorial.validarCorrida,
    duracionCorrida: sesionesHistorial.duracionCorrida,
    validarLista: sesionesListas.validarLista,
    crearLista: sesionesListas.crearLista,
    agregarItem: sesionesListas.agregarItem,
    quitarItem: sesionesListas.quitarItem,
    moverItem: sesionesListas.moverItem,
    siguiente: sesionesListas.siguiente,
    nuevaReproduccion: sesionesListas.nuevaReproduccion,
    resolverItems: sesionesListas.resolverItems,
    aBase64: sesionesArchivo.aBase64,
    deBase64: sesionesArchivo.deBase64,
    exportarSesion: sesionesArchivo.exportarSesion,
    importarSesion: sesionesArchivo.importarSesion,
    fusionar: sesionesArchivo.fusionar,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.Sesiones = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
