'use strict';

/** Incertidumbre declarada por cuerpo y tramo (justo en cada límite de tramo y a ambos lados). */
function vectoresDeIncertidumbres(E) {
  var vectores = [];
  [-3000, -1001, -1000, 0, 1799, 1800, 2000, 2049, 2050, 2500, 3000].forEach(function (anio) {
    var jd = E.diaJuliano(anio, 6, 1, 'gregoriano');
    E.CUERPOS.forEach(function (c) { vectores.push({ anio: anio, cuerpo: c, grados: E.incertidumbre(c, jd) }); });
  });
  return vectores;
}

module.exports = vectoresDeIncertidumbres;
