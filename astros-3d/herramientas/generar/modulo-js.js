'use strict';

// El catálogo con los valores derivados, para el visor (datos/generado/astros.js; abre sin servidor).

const { ajustarDerivados } = require('./derivados.js');

function generarJs(datos) {
  const astros = datos.astros.map(ajustarDerivados);
  const cuerpo = JSON.stringify({ version: datos.version, nota: datos.nota, categorias: datos.categorias, astros: astros }, null, 2);
  return '// Generado por herramientas/generar.js desde datos/estatico/astros.json: no lo edites a mano.\n' +
    'window.ASTROS_DATOS = ' + cuerpo + ';\n';
}

module.exports = { generarJs };
