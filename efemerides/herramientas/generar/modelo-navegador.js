'use strict';

/** El texto de datos/generado/modelo.js: el modelo como el navegador lo carga, sin servidor ni fetch (index.html se abre desde disco). */
function textoDelModeloParaElNavegador(modelo) {
  return "// GENERADO por herramientas/generar.js desde datos/estatico/modelo.json: no lo edites a mano.\n" +
    "(function (raiz, fabrica) {\n" +
    "  if (typeof module === 'object' && module.exports) module.exports = fabrica();\n" +
    "  else raiz.EfemeridesDatos = fabrica();\n" +
    "}(typeof self !== 'undefined' ? self : this, function () {\n" +
    "  return " + JSON.stringify(modelo) + ";\n" +
    "}));\n";
}

module.exports = textoDelModeloParaElNavegador;
