'use strict';

/*
 * Las respuestas de JS que el port a PHP tiene que repetir (php/pruebas/). El orden de las claves es el del archivo
 * generado: cambiarlo cambia datos/generado/vectores.json aunque las respuestas sean las mismas.
 */
var vectoresDeFechas = require('./fechas.js');
var vectoresDePosiciones = require('./posiciones.js');
var vectoresDeDias = require('./dias.js');
var vectoresDeEstiloAntiguo = require('./estilo-antiguo.js');
var vectoresDeIncertidumbres = require('./incertidumbres.js');
var vectoresDelCielo = require('./cielo.js');

function vectoresDe(E) {
  var fechas = vectoresDeFechas(E);
  var estiloAntiguo = vectoresDeEstiloAntiguo(E);
  return {
    version: E.VERSION,
    fechas_validas: fechas.fechas_validas,
    fechas_invalidas: fechas.fechas_invalidas,
    conversiones: fechas.conversiones,
    eras: fechas.eras,
    posiciones: vectoresDePosiciones(E),
    dias: vectoresDeDias(E),
    estilo_antiguo: estiloAntiguo.estilo_antiguo,
    estilo_antiguo_invalidos: estiloAntiguo.estilo_antiguo_invalidos,
    incertidumbres: vectoresDeIncertidumbres(E),
    cielo: vectoresDelCielo(E)
  };
}

module.exports = vectoresDe;
