/* Escalas de tiempo: el año con decimales de un día juliano y ΔT (la diferencia entre el tiempo terrestre y el universal). */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./constantes.js'), require('./validacion.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    raiz.EfemeridesNucleo.tiempo = fabrica(raiz.EfemeridesNucleo.constantes, raiz.EfemeridesNucleo.validacion);
  }
}(typeof self !== 'undefined' ? self : this, function (C, V) {
  'use strict';

  /** Año con decimales de un día juliano (para ΔT, la ayanamsa y los tramos de incertidumbre). */
  function anioDecimal(jd) {
    return 2000 + (jd - C.J2000) / 365.25;
  }

  /**
   * ΔT = TT − UT en segundos: la parábola de largo plazo de Morrison y Stephenson. Sirve para fechas antiguas, donde
   * el error es de minutos; hoy se equivoca en un minuto o dos, que a la Luna le cuesta menos de 0,02°.
   */
  function deltaT(jd) {
    V.comprobarNumero(jd, 'jd');
    var siglosDesde1820 = (anioDecimal(jd) - 1820) / 100;
    return -20 + 32 * siglosDesde1820 * siglosDesde1820;
  }

  /** Los siglos TT desde J2000 de un día juliano en UT: el tiempo con que se evalúan los planetas y la Luna. */
  function siglosDesdeJ2000(jdUT) {
    return (jdUT + deltaT(jdUT) / 86400 - C.J2000) / C.DIAS_POR_SIGLO;
  }

  return { anioDecimal: anioDecimal, deltaT: deltaT, siglosDesdeJ2000: siglosDesdeJ2000 };
}));
