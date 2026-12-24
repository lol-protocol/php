/* Busca el instante en que un ángulo que siempre crece llega a un valor: la usan las lunas (elongación) y las estaciones (Sol). */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./matematicas.js'), require('./calendario.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    var n = raiz.EfemeridesNucleo;
    n.busqueda = fabrica(n.matematicas, n.calendario);
  }
}(typeof self !== 'undefined' ? self : this, function (M, Cal) {
  'use strict';

  var MAXIMO_DE_PASOS = 40;
  /** Una millonésima de grado: menos de un segundo de tiempo, incluso para el Sol. */
  var TOLERANCIA_GRADOS = 1e-6;

  /**
   * El día juliano en que `angulo(jd)` vale `objetivo` grados, cerca de `jdAproximado`. El ángulo tiene que crecer siempre, a
   * unos `gradosPorDia`. Devuelve null si la búsqueda se sale del rango que cubren las tablas.
   */
  function instanteDelAngulo(angulo, objetivo, jdAproximado, gradosPorDia) {
    var jd = jdAproximado;
    for (var i = 0; i < MAXIMO_DE_PASOS; i++) {
      if (jd < Cal.JD_MINIMO || jd > Cal.JD_MAXIMO) return null;
      var falta = M.giroCorto(angulo(jd), objetivo);
      if (Math.abs(falta) < TOLERANCIA_GRADOS) break;
      jd += falta / gradosPorDia;
    }
    return jd;
  }

  return { instanteDelAngulo: instanteDelAngulo };
}));
