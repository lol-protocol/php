'use strict';

var ayudas = require('./ayudas.js');

/** Fechas con y sin hora, en los dos calendarios, con zona, zodiaco sideral y año de estilo antiguo. */
var DIAS_DE_PRUEBA = [
  { calendario: 'gregoriano', anio: 1987, mes: 1, dia: 27, opciones: {} },
  { calendario: 'gregoriano', anio: 1987, mes: 1, dia: 27, opciones: { hora: 14.5, zona: -5 } },
  { calendario: 'gregoriano', anio: 2024, mes: 3, dia: 20, opciones: { sistema: 'sideral' } },
  { calendario: 'juliano', anio: 1066, mes: 10, dia: 14, opciones: {} },
  { calendario: 'gregoriano', anio: 1918, mes: 2, dia: 14, opciones: { hora: 0, zona: 3 } },
  { calendario: 'juliano', anio: -44, mes: 3, dia: 15, opciones: { hora: 12, sistema: 'sideral' } },
  { calendario: 'gregoriano', anio: 2000, mes: 1, dia: 6, opciones: {} },
  { calendario: 'gregoriano', anio: 2000, mes: 1, dia: 21, opciones: { zona: 9 } },
  { calendario: 'juliano', anio: 3000, mes: 12, dia: 31, opciones: { hora: 23.5, zona: -14 } },
  { calendario: 'gregoriano', anio: 3000, mes: 12, dia: 31, opciones: { hora: 23.5, zona: -14 } },
  { calendario: 'juliano', anio: -3000, mes: 1, dia: 1, opciones: { hora: 0, zona: 14 } },
  { calendario: 'gregoriano', anio: -3000, mes: 1, dia: 1, opciones: { hora: 0, zona: 14 } },
  { calendario: 'juliano', anio: 3000, mes: 12, dia: 31, opciones: {} },
  // Mercurio cruza la frontera Capricornio–Acuario y retrocede dentro del mismo día (o casi): miran cada hora.
  { calendario: 'gregoriano', anio: 1970, mes: 1, dia: 4, opciones: {} },
  // Año de «estilo antiguo» (empieza el 25 de marzo): enero a 24 de marzo se calcula para el año siguiente.
  { calendario: 'juliano', anio: 1731, mes: 2, dia: 1, opciones: { anioDesdeMarzo: true } },
  { calendario: 'juliano', anio: 1731, mes: 3, dia: 24, opciones: { anioDesdeMarzo: true, hora: 12 } },
  { calendario: 'juliano', anio: 1731, mes: 3, dia: 25, opciones: { anioDesdeMarzo: true, hora: 12 } },
  { calendario: 'juliano', anio: 1731, mes: 12, dia: 31, opciones: { anioDesdeMarzo: true, sistema: 'sideral' } }
];

function vectoresDeDias(E) {
  return DIAS_DE_PRUEBA.map(function (d) {
    var p = E.posicionesDeUnaFecha(d.anio, d.mes, d.dia, d.calendario, d.opciones);
    var signos = {};
    var longitudes = {};
    E.CUERPOS.forEach(function (c) { signos[c] = p.signos[c]; longitudes[c] = ayudas.redondear(p.cuerpos[c].longitud); });
    return {
      calendario: d.calendario, anio: d.anio, mes: d.mes, dia: d.dia, opciones: d.opciones, preciso: p.preciso,
      signos: signos, longitudes: longitudes, fase: p.luna.fase, fecha_calculada: p.fecha_calculada
    };
  });
}

module.exports = vectoresDeDias;
