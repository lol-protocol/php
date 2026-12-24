/* Las lunas nuevas y llenas más cercanas a un instante: cuando la Luna está a 0° o a 180° del Sol en longitud. */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./matematicas.js'), require('./calendario.js'), require('./posiciones.js'), require('./zodiaco.js'), require('./busqueda.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    var n = raiz.EfemeridesNucleo;
    n.lunasCercanas = fabrica(n.matematicas, n.calendario, n.posiciones, n.zodiaco, n.busqueda);
  }
}(typeof self !== 'undefined' ? self : this, function (M, Cal, P, Z, B) {
  'use strict';

  /** Lo que la Luna se separa del Sol, en grados por día: de media y en su momento más lento. */
  var GRADOS_POR_DIA = 12.19;
  var GRADOS_POR_DIA_MINIMO = 10.8;

  function elongacion(jd) {
    var longitudes = P.longitudes(jd);
    return M.normalizarGrados(longitudes.luna - longitudes.sol);
  }

  /** Cuántas horas puede fallar el instante, por la incertidumbre declarada del Sol y de la Luna. */
  function margenEnHoras(jd) {
    return (Z.incertidumbre('sol', jd) + Z.incertidumbre('luna', jd)) / GRADOS_POR_DIA_MINIMO * 24;
  }

  function lunaEn(objetivo, jdAproximado) {
    var jd = B.instanteDelAngulo(elongacion, objetivo, jdAproximado, GRADOS_POR_DIA);
    return jd === null ? null : { jd: jd, margen_horas: margenEnHoras(jd) };
  }

  function anteriorYSiguiente(jdUT, objetivo) {
    var recorrido = M.normalizarGrados(elongacion(jdUT) - objetivo);
    return {
      anterior: lunaEn(objetivo, jdUT - recorrido / GRADOS_POR_DIA),
      siguiente: lunaEn(objetivo, jdUT + (360 - recorrido) / GRADOS_POR_DIA)
    };
  }

  /**
   * La luna nueva y la luna llena anteriores y siguientes a un instante: { nueva: { anterior, siguiente }, llena: {…} }. Cada una
   * es { jd, margen_horas }, o null si cae fuera del rango de las tablas (el primer y el último mes).
   */
  function lunasCercanas(jdUT) {
    Cal.comprobarDiaJulianoEnRango(jdUT);
    return { nueva: anteriorYSiguiente(jdUT, 0), llena: anteriorYSiguiente(jdUT, 180) };
  }

  return { lunasCercanas: lunasCercanas };
}));
