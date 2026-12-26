'use strict';

var ayudas = require('./ayudas.js');

/** Los extremos del rango, el salto entre las tablas del JPL (1800 y 2050) y fechas corrientes. */
function instantesDePrueba(E) {
  return [
    E.JD_MINIMO, E.JD_MAXIMO, 2451545.0 - 36525 * 2 + 0.2, 2451545.0 + 36525 * 0.5 - 0.2, 2451545.0,
    E.diaJuliano(1987, 1, 27, 'gregoriano') + 0.5, E.diaJuliano(1066, 10, 14, 'juliano') + 0.5, E.diaJuliano(-44, 3, 15, 'juliano') + 0.5,
    E.diaJuliano(2024, 8, 5, 'gregoriano') + 0.5, E.diaJuliano(2024, 8, 15, 'gregoriano') + 0.5
  ];
}

/** Una copia del objeto con sus números redondeados (lo demás, igual y en el mismo orden); null se queda en null. */
function redondeado(objeto) {
  if (!objeto) return objeto;
  var copia = {};
  Object.keys(objeto).forEach(function (k) { copia[k] = typeof objeto[k] === 'number' ? ayudas.redondear(objeto[k]) : objeto[k]; });
  return copia;
}

/** Las parejas anterior/siguiente de cada clave (lunas por fase, eclipses por astro), redondeadas. */
function ladosRedondeados(sucesos) {
  var copia = {};
  Object.keys(sucesos).forEach(function (k) { copia[k] = { anterior: redondeado(sucesos[k].anterior), siguiente: redondeado(sucesos[k].siguiente) }; });
  return copia;
}

function vectorDeInstante(E, jd) {
  var movimientos = E.movimientos(jd);
  E.CUERPOS.forEach(function (c) { movimientos[c] = redondeado(movimientos[c]); });
  return {
    jd: jd,
    movimientos: movimientos,
    lunas: ladosRedondeados(E.lunasCercanas(jd)),
    angulos: E.angulosEntreAstros(E.longitudes(jd)).map(redondeado),
    eclipses: ladosRedondeados(E.eclipsesCercanos(jd))
  };
}

/** Movimientos, lunas y ángulos de cada instante, y las estaciones de varios años (con el primero, el último y uno de tres). */
function vectoresDelCielo(E) {
  var anios = [
    [2024, 'gregoriano', 0], [1987, 'gregoriano', -5], [1800, 'gregoriano', 0], [2050, 'gregoriano', 0], [1066, 'juliano', 0],
    [-3000, 'juliano', 14], [-3000, 'gregoriano', 14], [3000, 'juliano', -14], [3000, 'gregoriano', -14]
  ];
  return {
    instantes: instantesDePrueba(E).map(function (jd) { return vectorDeInstante(E, jd); }),
    estaciones: anios.map(function (a) {
      var estaciones = E.estacionesDelAnio(a[0], a[1], a[2]).map(redondeado);
      return { anio: a[0], calendario: a[1], zona: a[2], estaciones: estaciones };
    })
  };
}

module.exports = vectoresDelCielo;
