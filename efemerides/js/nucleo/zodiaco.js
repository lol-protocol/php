/*
 * El zodiaco: el signo de una longitud (tropical, o sideral con la ayanamsa de Lahiri), qué tan cerca está del límite de su signo
 * y la incertidumbre declarada del cálculo.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./constantes.js'), require('./matematicas.js'), require('./validacion.js'), require('./tiempo.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    var n = raiz.EfemeridesNucleo;
    n.zodiaco = fabrica(n.constantes, n.matematicas, n.validacion, n.tiempo);
  }
}(typeof self !== 'undefined' ? self : this, function (C, M, V, T) {
  'use strict';

  var MODELO = C.MODELO;

  /** Distancia entre el equinoccio tropical y el origen sideral (ayanamsa de Lahiri), en grados. */
  function ayanamsa(jd) {
    V.comprobarNumero(jd, 'jd');
    return MODELO.ayanamsa_lahiri.j2000 + (jd - C.J2000) / 365.25 * MODELO.ayanamsa_lahiri.por_anio_segundos / 3600;
  }

  /** Una longitud tropical pasada al zodiaco que se pide (en el sideral se le resta la ayanamsa), en [0, 360). */
  function longitudEnZodiaco(longitudTropical, sistema, jdUT) {
    return M.normalizarGrados(longitudTropical - (sistema === 'sideral' ? ayanamsa(jdUT) : 0));
  }

  /**
   * El signo de una longitud tropical, o sideral (Lahiri) si se pide: {signo, indice, grado}. Con el zodiaco sideral
   * hace falta `jdUT`: la ayanamsa crece unos 50″ al año y sin la fecha el resultado sería un signo equivocado.
   */
  function signoDeLongitud(longitud, sistema, jdUT) {
    var sistemaElegido = sistema === undefined ? 'tropical' : sistema;
    V.comprobarSistema(sistemaElegido);
    if (typeof longitud !== 'number' || !isFinite(longitud)) throw new TypeError('longitud debe ser un número');
    if (sistemaElegido === 'sideral' && (typeof jdUT !== 'number' || !isFinite(jdUT))) {
      throw new TypeError('con el zodiaco sideral hace falta jdUT, el día juliano: la ayanamsa cambia con los años');
    }
    var longitudEnElSigno = longitudEnZodiaco(longitud, sistemaElegido, jdUT);
    var indice = Math.min(11, Math.floor(longitudEnElSigno / 30));
    return { signo: C.SIGNOS[indice], indice: indice, grado: longitudEnElSigno - indice * 30 };
  }

  /**
   * La incertidumbre declarada, en grados, de la longitud de un cuerpo en un día juliano: el error máximo medido contra
   * JPL Horizons en ese tramo de años, con holgura (ver «incertidumbre_grados» en datos/estatico/modelo.json).
   */
  function incertidumbre(cuerpo, jd) {
    var tabla = MODELO.incertidumbre_grados;
    // hasOwnProperty: «constructor» o «toString» no son cuerpos aunque `por_cuerpo[cuerpo]` los encuentre en el prototipo.
    if (!Object.prototype.hasOwnProperty.call(tabla.por_cuerpo, cuerpo)) throw new RangeError("cuerpo desconocido: '" + cuerpo + "'");
    var porTramo = tabla.por_cuerpo[cuerpo];
    V.comprobarNumero(jd, 'jd');
    var anio = T.anioDecimal(jd);
    var limites = tabla.tramos_hasta_anio;
    return porTramo[anio < limites[0] ? 0 : anio < limites[1] ? 1 : anio < limites[2] ? 2 : 3];
  }

  /**
   * Qué tan cerca está una longitud (ya en el zodiaco que se use) del límite de su signo: los grados que le faltan
   * al límite más cercano y el signo que hay al otro lado.
   */
  function margenDeSigno(longitud) {
    V.comprobarNumero(longitud, 'longitud');
    var longitudNormal = M.normalizarGrados(longitud);
    var indice = Math.min(11, Math.floor(longitudNormal / 30));
    var gradoEnElSigno = longitudNormal - indice * 30;
    var cercaDelInicio = gradoEnElSigno < 15;
    return {
      margen: cercaDelInicio ? gradoEnElSigno : 30 - gradoEnElSigno,
      vecino: C.SIGNOS[cercaDelInicio ? (indice + 11) % 12 : (indice + 1) % 12]
    };
  }

  return {
    ayanamsa: ayanamsa,
    longitudEnZodiaco: longitudEnZodiaco,
    signoDeLongitud: signoDeLongitud,
    incertidumbre: incertidumbre,
    margenDeSigno: margenDeSigno
  };
}));
