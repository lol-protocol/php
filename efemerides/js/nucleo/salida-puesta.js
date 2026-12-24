/*
 * La salida y la puesta del Sol en un lugar. Solo está en JS, sin port a PHP: el lugar de una persona se queda en su navegador.
 *
 * El Sol sale o se pone cuando su centro está a -0,833° del horizonte: 0,567° de refracción media y 0,266° de radio. Es para un
 * horizonte llano a nivel del mar; las montañas y la altura del lugar cambian la hora.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(
      require('./constantes.js'), require('./matematicas.js'), require('./validacion.js'), require('./calendario.js'),
      require('./tiempo.js'), require('./posiciones.js')
    );
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    var n = raiz.EfemeridesNucleo;
    n.salidaPuesta = fabrica(n.constantes, n.matematicas, n.validacion, n.calendario, n.tiempo, n.posiciones);
  }
}(typeof self !== 'undefined' ? self : this, function (C, M, V, Cal, T, P) {
  'use strict';

  var RADIANES = C.RADIANES_POR_GRADO;
  var ALTURA_DEL_BORDE = -0.833;
  /** Cada cuánto se mira la altura del Sol: un día o una noche polar de menos de 10 minutos podría pasar de largo. */
  var PASOS_POR_DIA = 144;
  /** Oblicuidad de la eclíptica en grados (Meeus, cap. 22): el valor en J2000 y sus términos por siglo. */
  var OBLICUIDAD = [23.4392911, -0.0130042, -1.64e-7, 5.04e-7];
  /** Tiempo sidéreo medio de Greenwich en grados (Meeus, cap. 12): el valor en J2000 y lo que gira la Tierra en un día. */
  var SIDEREO_EN_J2000 = 280.46061837;
  var GIRO_POR_DIA = 360.98564736629;

  /** La altura del centro del Sol sobre el horizonte, en grados y sin refracción. */
  function alturaDelSol(jdUT, latitud, longitud) {
    var t = T.siglosDesdeJ2000(jdUT);
    var oblicuidad = M.evaluarPolinomio(OBLICUIDAD, t) * RADIANES;
    var sol = P.longitudes(jdUT).sol * RADIANES;
    var ascensionRecta = Math.atan2(Math.cos(oblicuidad) * Math.sin(sol), Math.cos(sol));
    var declinacion = Math.asin(Math.sin(oblicuidad) * Math.sin(sol));
    var sidereoLocal = (SIDEREO_EN_J2000 + GIRO_POR_DIA * (jdUT - C.J2000) + 0.000387933 * t * t + longitud) * RADIANES;
    var fi = latitud * RADIANES;
    return Math.asin(Math.sin(fi) * Math.sin(declinacion) + Math.cos(fi) * Math.cos(declinacion) * Math.cos(sidereoLocal - ascensionRecta)) / RADIANES;
  }

  /** El instante en que `sobreElHorizonte` cambia entre dos instantes que lo rodean, por bisección (menos de un segundo). */
  function instanteDelCambio(sobreElHorizonte, desde, hasta) {
    var alPrincipio = sobreElHorizonte(desde);
    for (var i = 0; i < 12; i++) {
      var medio = (desde + hasta) / 2;
      if (sobreElHorizonte(medio) === alPrincipio) desde = medio; else hasta = medio;
    }
    return (desde + hasta) / 2;
  }

  /**
   * La salida y la puesta del Sol en el día que empieza en `jdMedianoche` (UT): { salida, puesta, estado }, en días julianos, o
   * null la que no ocurra ese día. El estado es 'normal', 'dia_polar' (no se pone) o 'noche_polar' (no sale). La latitud norte y
   * la longitud este son positivas.
   */
  function salidaYPuesta(jdMedianoche, latitud, longitud) {
    Cal.comprobarDiaJulianoEnRango(jdMedianoche);
    V.comprobarEnRango(latitud, -90, 90, 'latitud debe estar entre -90 y 90 grados');
    V.comprobarEnRango(longitud, -180, 180, 'longitud debe estar entre -180 y 180 grados');
    function sobreElHorizonte(jd) { return alturaDelSol(jd, latitud, longitud) > ALTURA_DEL_BORDE; }
    var resultado = { salida: null, puesta: null, estado: 'normal' };
    var arriba = sobreElHorizonte(jdMedianoche);
    for (var paso = 1; paso <= PASOS_POR_DIA; paso++) {
      var jd = jdMedianoche + paso / PASOS_POR_DIA;
      var sigueArriba = sobreElHorizonte(jd);
      if (sigueArriba === arriba) continue;
      var suceso = sigueArriba ? 'salida' : 'puesta';
      if (resultado[suceso] === null) resultado[suceso] = instanteDelCambio(sobreElHorizonte, jd - 1 / PASOS_POR_DIA, jd);
      arriba = sigueArriba;
    }
    if (resultado.salida === null && resultado.puesta === null) resultado.estado = arriba ? 'dia_polar' : 'noche_polar';
    return resultado;
  }

  return { salidaYPuesta: salidaYPuesta };
}));
