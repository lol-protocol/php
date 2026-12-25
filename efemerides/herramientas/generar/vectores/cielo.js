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

function lunaRedondeada(luna) {
  return luna && { jd: ayudas.redondear(luna.jd), margen_horas: ayudas.redondear(luna.margen_horas) };
}

function eclipseRedondeado(e) {
  return e && {
    astro: e.astro, clase: e.clase, jd: ayudas.redondear(e.jd), jd_tt: ayudas.redondear(e.jd_tt), gamma: ayudas.redondear(e.gamma),
    magnitud: e.magnitud === null ? null : ayudas.redondear(e.magnitud), margen_horas: ayudas.redondear(e.margen_horas)
  };
}

function vectorDeInstante(E, jd) {
  var movimientos = E.movimientos(jd);
  var lunas = E.lunasCercanas(jd);
  E.CUERPOS.forEach(function (c) { movimientos[c].velocidad = ayudas.redondear(movimientos[c].velocidad); });
  Object.keys(lunas).forEach(function (fase) {
    lunas[fase] = { anterior: lunaRedondeada(lunas[fase].anterior), siguiente: lunaRedondeada(lunas[fase].siguiente) };
  });
  var angulos = E.angulosEntreAstros(E.longitudes(jd)).map(function (a) {
    return { astros: a.astros, angulo: a.angulo, separacion: ayudas.redondear(a.separacion), diferencia: ayudas.redondear(a.diferencia) };
  });
  var eclipses = E.eclipsesCercanos(jd);
  Object.keys(eclipses).forEach(function (astro) {
    eclipses[astro] = { anterior: eclipseRedondeado(eclipses[astro].anterior), siguiente: eclipseRedondeado(eclipses[astro].siguiente) };
  });
  return { jd: jd, movimientos: movimientos, lunas: lunas, angulos: angulos, eclipses: eclipses };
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
      var estaciones = E.estacionesDelAnio(a[0], a[1], a[2]).map(function (s) {
        return { id: s.id, jd: ayudas.redondear(s.jd), margen_horas: ayudas.redondear(s.margen_horas) };
      });
      return { anio: a[0], calendario: a[1], zona: a[2], estaciones: estaciones };
    })
  };
}

module.exports = vectoresDelCielo;
