'use strict';

var ayudas = require('./ayudas.js');

/** El año moderno y la doble fecha; lo que no tiene sentido (año antes del 1, mes o día fuera de rango) tiene que lanzar. */
function vectoresDeEstiloAntiguo(E) {
  var validos = [[1731, 2, 1], [1731, 3, 24], [1731, 3, 25], [1731, 12, 31], [1699, 1, 1], [1704, 1, 1], [1, 1, 1], [1750, 3, 24], [1750, 3, 25]];
  var invalidos = [[0, 2, 1], [-44, 3, 15], [1731, 0, 1], [1731, 13, 1], [1731, 2, 0], [1731, 2, 32]];
  return {
    estilo_antiguo: validos.map(function (f) {
      return { anio: f[0], mes: f[1], dia: f[2], anio_moderno: E.anioDeEstiloAntiguo(f[0], f[1], f[2]), doble_fecha: E.dobleFecha(f[0], f[1], f[2]) };
    }),
    estilo_antiguo_invalidos: invalidos.map(function (f) {
      [E.anioDeEstiloAntiguo, E.dobleFecha].forEach(function (funcion) {
        ayudas.comprobarQueLanza(function () { funcion(f[0], f[1], f[2]); }, 'el estilo antiguo ' + f.join('-'));
      });
      return { anio: f[0], mes: f[1], dia: f[2] };
    })
  };
}

module.exports = vectoresDeEstiloAntiguo;
