'use strict';

/**
 * El texto de un archivo de datos/generado/*.js: un JSON de datos/estatico/ como el navegador lo carga, sin servidor ni fetch
 * (index.html se abre desde disco). `origen` es el nombre del JSON y `global`, el nombre con que queda en la página.
 */
function textoDelModuloParaElNavegador(origen, global, datos) {
  return '// GENERADO por herramientas/generar.js desde datos/estatico/' + origen + ': no lo edites a mano.\n' +
    "(function (raiz, fabrica) {\n" +
    "  if (typeof module === 'object' && module.exports) module.exports = fabrica();\n" +
    "  else raiz." + global + " = fabrica();\n" +
    "}(typeof self !== 'undefined' ? self : this, function () {\n" +
    "  return " + JSON.stringify(datos) + ";\n" +
    "}));\n";
}

module.exports = textoDelModuloParaElNavegador;
