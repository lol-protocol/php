/*
 * Las posiciones de los cuerpos en un instante: las longitudes de todos, su signo y grado, el margen al límite del signo, la fase
 * de la Luna y los signos por los que pasa cada cuerpo en un día.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(
      require('./constantes.js'), require('./matematicas.js'), require('./validacion.js'), require('./calendario.js'),
      require('./tiempo.js'), require('./planetas.js'), require('./luna.js'), require('./zodiaco.js')
    );
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    var n = raiz.EfemeridesNucleo;
    n.posiciones = fabrica(n.constantes, n.matematicas, n.validacion, n.calendario, n.tiempo, n.planetas, n.luna, n.zodiaco);
  }
}(typeof self !== 'undefined' ? self : this, function (C, M, V, Cal, T, Planetas, Luna, Z) {
  'use strict';

  /**
   * Las longitudes eclípticas tropicales (0 a 360°) del Sol, la Luna y los siete planetas en un día juliano en
   * tiempo universal. Son geocéntricas y aparentes, salvo la nutación y la aberración (menos de 0,01°).
   */
  function longitudes(jdUT) {
    Cal.comprobarDiaJulianoEnRango(jdUT);
    var t = (jdUT + T.deltaT(jdUT) / 86400 - C.J2000) / C.DIAS_POR_SIGLO;
    var delSolYPlanetas = Planetas.longitudesDeSolYPlanetas(t);
    var resultado = { sol: delSolYPlanetas.sol, luna: Luna.longitudLuna(t) };
    C.PLANETAS.forEach(function (planeta) { resultado[planeta] = delSolYPlanetas[planeta]; });
    return resultado;
  }

  /**
   * Todo para un instante (día juliano en UT): longitud, signo y grado de cada cuerpo, y la fase de la Luna. Cada
   * cuerpo trae además qué tan cerca está del límite de su signo (`margen_grados`, y el `signo_vecino` al otro lado)
   * y `dudoso`: verdadero si ese margen es menor que la incertidumbre del cálculo, o sea, si el signo real podría ser
   * el vecino.
   */
  function posiciones(jdUT, sistema) {
    var sistemaElegido = sistema === undefined ? 'tropical' : sistema;
    V.comprobarSistema(sistemaElegido);
    var tropicales = longitudes(jdUT);
    var cuerpos = {};
    C.CUERPOS.forEach(function (cuerpo) {
      var signo = Z.signoDeLongitud(tropicales[cuerpo], sistemaElegido, jdUT);
      var longitudMostrada = Z.longitudEnZodiaco(tropicales[cuerpo], sistemaElegido, jdUT);
      var limite = Z.margenDeSigno(longitudMostrada);
      var incertidumbre = Z.incertidumbre(cuerpo, jdUT);
      cuerpos[cuerpo] = {
        longitud: longitudMostrada, signo: signo.signo, grado: signo.grado,
        margen_grados: limite.margen, signo_vecino: limite.vecino, incertidumbre_grados: incertidumbre, dudoso: limite.margen < incertidumbre
      };
    });
    return { jd: jdUT, sistema: sistemaElegido, cuerpos: cuerpos, luna: Luna.faseLunar(tropicales.sol, tropicales.luna) };
  }

  /**
   * Los signos por los que pasa cada cuerpo entre dos instantes, en orden de aparición, mirando cada hora. No basta
   * comparar el principio con el final: un planeta que cruza el límite de un signo y retrocede el mismo día
   * (movimiento retrógrado en la cúspide) empieza y termina en el mismo signo, pero estuvo en el otro.
   */
  function signosDelDia(jdInicio, sistema) {
    var signos = {};
    C.CUERPOS.forEach(function (cuerpo) { signos[cuerpo] = []; });
    for (var hora = 0; hora <= 24; hora++) {
      var jd = hora === 24 ? jdInicio + 1 - 1e-9 : jdInicio + hora / 24;
      var tropicales = longitudes(jd);
      C.CUERPOS.forEach(function (cuerpo) {
        var signo = Z.signoDeLongitud(tropicales[cuerpo], sistema, jd).signo;
        if (signos[cuerpo].indexOf(signo) === -1) signos[cuerpo].push(signo);
      });
    }
    return signos;
  }

  return { longitudes: longitudes, posiciones: posiciones, signosDelDia: signosDelDia };
}));
