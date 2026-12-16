'use strict';

var ayudas = require('./ayudas.js');

/** Los instantes: los extremos del rango, el cambio de tabla del JPL (T = -2 y T = 0,5) y fechas corrientes. */
function instantesDePrueba(E) {
  var J = 2451545.0;
  return [
    J, J + 0.3, J - 36525 * 2 + 0.001, J - 36525 * 2 - 0.001, J + 36525 * 0.5 - 0.001, J + 36525 * 0.5 + 0.001,
    E.diaJuliano(-3000, 1, 1, 'juliano') + 1, E.diaJuliano(3000, 12, 30, 'gregoriano'),
    E.diaJuliano(1582, 10, 15, 'gregoriano') + 0.5, E.diaJuliano(1987, 1, 27, 'gregoriano') + 0.25,
    E.diaJuliano(1900, 6, 21, 'gregoriano') + 0.9, E.diaJuliano(1969, 7, 20, 'gregoriano') + 0.8,
    E.diaJuliano(1066, 10, 14, 'juliano') + 0.5, E.diaJuliano(-44, 3, 15, 'juliano') + 0.5,
    E.diaJuliano(1, 1, 1, 'juliano') + 0.5, E.diaJuliano(-1000, 5, 5, 'juliano') + 0.1,
    E.diaJuliano(2024, 12, 21, 'gregoriano') + 0.4, E.diaJuliano(2030, 3, 20, 'gregoriano') + 0.6
  ];
}

/** Las posiciones de cada instante en los dos zodiacos, con los números redondeados. */
function vectoresDePosiciones(E) {
  var vectores = [];
  instantesDePrueba(E).forEach(function (jd) {
    E.SISTEMAS.forEach(function (sistema) {
      var p = E.posiciones(jd, sistema);
      var cuerpos = {};
      E.CUERPOS.forEach(function (c) {
        var q = p.cuerpos[c];
        cuerpos[c] = {
          longitud: ayudas.redondear(q.longitud), signo: q.signo, grado: ayudas.redondear(q.grado),
          margen_grados: ayudas.redondear(q.margen_grados), signo_vecino: q.signo_vecino,
          incertidumbre_grados: q.incertidumbre_grados, dudoso: q.dudoso
        };
      });
      vectores.push({
        jd: jd, sistema: sistema, cuerpos: cuerpos,
        luna: { fase: p.luna.fase, elongacion: ayudas.redondear(p.luna.elongacion), iluminacion: ayudas.redondear(p.luna.iluminacion) }
      });
    });
  });
  return vectores;
}

module.exports = vectoresDePosiciones;
