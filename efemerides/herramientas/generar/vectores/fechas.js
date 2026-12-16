'use strict';

var ayudas = require('./ayudas.js');

/** Fechas válidas (con su día juliano), inválidas (que tienen que lanzar), conversiones entre calendarios y eras. */
function vectoresDeFechas(E) {
  var validas = [
    ['gregoriano', 2000, 1, 1], ['gregoriano', 1987, 1, 27], ['gregoriano', 1900, 3, 1],
    ['juliano', 1900, 2, 29], ['gregoriano', 2000, 2, 29], ['gregoriano', 1582, 10, 15],
    ['juliano', 1582, 10, 4], ['juliano', 1582, 10, 10], ['gregoriano', 1582, 10, 10],
    ['juliano', 1752, 9, 2], ['gregoriano', 1752, 9, 14], ['juliano', 1000, 1, 1],
    ['juliano', 1, 1, 1], ['juliano', 0, 12, 31], ['juliano', -44, 3, 15],
    ['juliano', -3000, 1, 1], ['gregoriano', 3000, 12, 31], ['gregoriano', -3000, 1, 1],
    ['juliano', 3000, 12, 31], ['gregoriano', 1918, 2, 14], ['juliano', 1918, 2, 1]
  ];
  var invalidas = [
    ['gregoriano', 1900, 2, 29], ['gregoriano', 2023, 2, 29], ['juliano', 1901, 2, 29],
    ['gregoriano', 2024, 4, 31], ['gregoriano', 2024, 13, 1], ['gregoriano', 2024, 0, 1],
    ['gregoriano', 2024, 1, 0], ['gregoriano', 2024, 1, 32], ['gregoriano', -3001, 1, 1],
    ['juliano', 3001, 1, 1], ['antiguo', 2000, 1, 1]
  ];
  var cambios = [
    ['gregoriano', 1582, 10, 15, 'juliano'], ['juliano', 1582, 10, 4, 'gregoriano'],
    ['juliano', 1752, 9, 2, 'gregoriano'], ['gregoriano', 2000, 1, 1, 'juliano'],
    ['juliano', 1, 1, 1, 'gregoriano'], ['gregoriano', 1918, 2, 14, 'juliano'],
    ['juliano', 1900, 2, 29, 'gregoriano'], ['gregoriano', 1987, 1, 27, 'gregoriano']
  ];
  var eras = [[1, 'dC'], [2024, 'dC'], [1, 'aC'], [44, 'aC'], [3001, 'aC']];

  return {
    fechas_validas: validas.map(function (f) {
      return { calendario: f[0], anio: f[1], mes: f[2], dia: f[3], jd: E.validarFecha(f[1], f[2], f[3], f[0]) };
    }),
    fechas_invalidas: invalidas.map(function (f) {
      ayudas.comprobarQueLanza(function () { E.validarFecha(f[1], f[2], f[3], f[0]); }, 'la fecha inválida ' + f.join('-'));
      return { calendario: f[0], anio: f[1], mes: f[2], dia: f[3] };
    }),
    conversiones: cambios.map(function (c) {
      var r = E.convertirFecha(c[1], c[2], c[3], c[0], c[4]);
      return { desde: c[0], anio: c[1], mes: c[2], dia: c[3], hacia: c[4], resultado: [r.anio, r.mes, r.dia] };
    }),
    eras: eras.map(function (e) { return { anio: e[0], era: e[1], astronomico: E.anioAstronomico(e[0], e[1]) }; })
  };
}

module.exports = vectoresDeFechas;
