/* La Luna: su longitud (los 32 términos mayores de la serie de Meeus) y su fase a partir de las longitudes del Sol y de la Luna. */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./constantes.js'), require('./matematicas.js'), require('./validacion.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    raiz.EfemeridesNucleo.luna = fabrica(raiz.EfemeridesNucleo.constantes, raiz.EfemeridesNucleo.matematicas, raiz.EfemeridesNucleo.validacion);
  }
}(typeof self !== 'undefined' ? self : this, function (C, M, V) {
  'use strict';

  var MODELO = C.MODELO;
  var RADIANES = C.RADIANES_POR_GRADO;

  /** Longitud eclíptica tropical de la Luna (equinoccio de la fecha) para t siglos TT desde J2000. */
  function longitudLuna(t) {
    var luna = MODELO.luna;
    var longitudMedia = M.evaluarPolinomio(luna.media, t);
    var elongacionMedia = M.evaluarPolinomio(luna.d, t) * RADIANES;
    var anomaliaDelSol = M.evaluarPolinomio(luna.m, t) * RADIANES;
    var anomaliaDeLaLuna = M.evaluarPolinomio(luna.mp, t) * RADIANES;
    var argumentoDeLatitud = M.evaluarPolinomio(luna.f, t) * RADIANES;
    var excentricidadDeLaTierra = M.evaluarPolinomio(luna.excentricidad, t);
    var suma = 0;
    MODELO.terminos_lunares.forEach(function (termino) {
      var argumento = termino[0] * elongacionMedia + termino[1] * anomaliaDelSol + termino[2] * anomaliaDeLaLuna + termino[3] * argumentoDeLatitud;
      suma += termino[4] * Math.pow(excentricidadDeLaTierra, Math.abs(termino[1])) * Math.sin(argumento);
    });
    suma += luna.aditivos[0] * Math.sin((luna.a1[0] + luna.a1[1] * t) * RADIANES)
      + luna.aditivos[1] * Math.sin(longitudMedia * RADIANES - argumentoDeLatitud)
      + luna.aditivos[2] * Math.sin((luna.a2[0] + luna.a2[1] * t) * RADIANES);
    return M.normalizarGrados(longitudMedia + suma / 1e6);
  }

  /** La fase de la Luna a partir de las longitudes del Sol y de la Luna. */
  function faseLunar(longitudDelSol, longitudDeLaLuna) {
    V.comprobarNumero(longitudDelSol, 'lonSol');
    V.comprobarNumero(longitudDeLaLuna, 'lonLuna');
    var elongacion = M.normalizarGrados(longitudDeLaLuna - longitudDelSol);
    return {
      fase: C.FASES[Math.floor(M.normalizarGrados(elongacion + 22.5) / 45)],
      elongacion: elongacion,
      iluminacion: (1 - Math.cos(elongacion * RADIANES)) / 2
    };
  }

  return { longitudLuna: longitudLuna, faseLunar: faseLunar };
}));
