'use strict';

// Lo que carga el visor sin servidor: el catálogo con los valores derivados (datos/generado/astros.js) y los nombres en
// 30 idiomas (datos/generado/nombres.js).

const { ajustarDerivados } = require('./derivados.js');

function generarJs(datos) {
  const astros = datos.astros.map(ajustarDerivados);
  const cuerpo = JSON.stringify({ version: datos.version, nota: datos.nota, categorias: datos.categorias, astros: astros }, null, 2);
  return '// Generado por herramientas/generar.js desde datos/estatico/astros.json: no lo edites a mano.\n' +
    'window.ASTROS_DATOS = ' + cuerpo + ';\n';
}

function generarNombresJs(datos) {
  return '// Generado por herramientas/generar.js desde datos/estatico/nombres.json: no lo edites a mano.\n' +
    'window.ASTROS_NOMBRES = ' + JSON.stringify({ idiomas: datos.idiomas, nombres: datos.nombres }, null, 2) + ';\n';
}

module.exports = { generarJs, generarNombresJs };
