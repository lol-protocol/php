/*
 * Los ángulos entre dos cuerpos vistos desde la Tierra, medidos sobre la eclíptica (la diferencia de longitudes). Es geometría: no
 * se les atribuye ningún significado.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./constantes.js'), require('./matematicas.js'), require('./validacion.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    var n = raiz.EfemeridesNucleo;
    n.angulos = fabrica(n.constantes, n.matematicas, n.validacion);
  }
}(typeof self !== 'undefined' ? self : this, function (C, M, V) {
  'use strict';

  /** Los ángulos que se buscan, con sus nombres de siempre. */
  var ANGULOS = [
    { id: 'conjuncion', grados: 0 }, { id: 'sextil', grados: 60 }, { id: 'cuadratura', grados: 90 },
    { id: 'trigono', grados: 120 }, { id: 'oposicion', grados: 180 }
  ];
  var TOLERANCIA_POR_OMISION = 5;
  /** Con menos de 15°, una pareja cumple como mucho un ángulo (los más próximos entre sí distan 30°). */
  var TOLERANCIA_MAXIMA = 14;

  function anguloCercano(separacion, tolerancia) {
    return ANGULOS.filter(function (angulo) { return Math.abs(separacion - angulo.grados) <= tolerancia; })[0];
  }

  /**
   * Las parejas de cuerpos que están a menos de `tolerancia` grados de uno de esos ángulos, en el orden de CUERPOS: una lista de
   * { astros: [a, b], angulo, separacion, diferencia }. `longitudes` es lo que devuelve longitudes(jdUT).
   */
  function angulosEntreAstros(longitudes, tolerancia) {
    var toleranciaElegida = tolerancia === undefined ? TOLERANCIA_POR_OMISION : tolerancia;
    V.comprobarEnRango(toleranciaElegida, 0, TOLERANCIA_MAXIMA, 'tolerancia debe estar entre 0 y ' + TOLERANCIA_MAXIMA + ' grados');
    C.CUERPOS.forEach(function (cuerpo) { V.comprobarNumero(longitudes[cuerpo], 'la longitud de ' + cuerpo); });
    var encontrados = [];
    C.CUERPOS.forEach(function (a, i) {
      C.CUERPOS.slice(i + 1).forEach(function (b) {
        var separacion = Math.abs(M.giroCorto(longitudes[a], longitudes[b]));
        var angulo = anguloCercano(separacion, toleranciaElegida);
        if (angulo) encontrados.push({ astros: [a, b], angulo: angulo.id, separacion: separacion, diferencia: Math.abs(separacion - angulo.grados) });
      });
    });
    return encontrados;
  }

  return { ANGULOS: ANGULOS, angulosEntreAstros: angulosEntreAstros };
}));
