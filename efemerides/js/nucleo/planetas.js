/*
 * El Sol y los siete planetas: elementos keplerianos aproximados del JPL (Standish y Williams), la Tabla 1 entre 1800 y 2050 y la
 * Tabla 2 (con sus términos extra para los cuatro gigantes) fuera de ese tramo. La Tierra es el baricentro Tierra-Luna y el
 * Sol, su opuesto. El tiempo `t` de este módulo son siglos TT desde J2000.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./constantes.js'), require('./matematicas.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    raiz.EfemeridesNucleo.planetas = fabrica(raiz.EfemeridesNucleo.constantes, raiz.EfemeridesNucleo.matematicas);
  }
}(typeof self !== 'undefined' ? self : this, function (C, M) {
  'use strict';

  var MODELO = C.MODELO;
  var RADIANES = C.RADIANES_POR_GRADO;

  /** Resuelve la ecuación de Kepler por Newton y devuelve la anomalía excéntrica, en radianes. */
  function anomaliaExcentrica(anomaliaMediaGrados, excentricidad) {
    var anomaliaMedia = anomaliaMediaGrados * RADIANES;
    var anomalia = anomaliaMedia + excentricidad * Math.sin(anomaliaMedia);
    for (var i = 0; i < 50; i++) {
      var correccion = (anomaliaMedia - (anomalia - excentricidad * Math.sin(anomalia))) / (1 - excentricidad * Math.cos(anomalia));
      anomalia += correccion;
      if (Math.abs(correccion) < 1e-12) break;
    }
    return anomalia;
  }

  /** Los seis elementos orbitales de un cuerpo en `t`: cada uno es su valor en J2000 más su velocidad por siglo. */
  function elementosEn(nombre, t, usaTabla1) {
    var tabla = usaTabla1 ? MODELO.tabla1.elementos : MODELO.tabla2.elementos;
    var coeficientes = tabla[nombre];
    var elementos = {};
    MODELO.orden_elementos.forEach(function (clave) { elementos[clave] = coeficientes[clave][0] + coeficientes[clave][1] * t; });
    return elementos;
  }

  /** ¿Cae `t` en el tramo de la Tabla 1 del JPL (1800 a 2050)? Fuera de él se usa la Tabla 2. */
  function usaTabla1En(t) { return t >= MODELO.tabla1.desde_T && t <= MODELO.tabla1.hasta_T; }

  /** Posición heliocéntrica (x, y, z) de un cuerpo en la eclíptica media de J2000, en ua. */
  function vectorHeliocentrico(nombre, t) {
    var usaTabla1 = usaTabla1En(t);
    var el = elementosEn(nombre, t, usaTabla1);
    var argumentoDelPerihelio = el.varpi - el.Omega;
    var anomaliaMedia = el.L - el.varpi;
    var terminosExtra = usaTabla1 ? null : MODELO.tabla2.terminos_m[nombre];
    if (terminosExtra) {
      anomaliaMedia += terminosExtra.b * t * t
        + terminosExtra.c * Math.cos(terminosExtra.f * t * RADIANES)
        + terminosExtra.s * Math.sin(terminosExtra.f * t * RADIANES);
    }
    anomaliaMedia = ((anomaliaMedia + 180) % 360 + 360) % 360 - 180;
    var u = anomaliaExcentrica(anomaliaMedia, el.e);
    // Posición en el plano de la órbita, con el Sol en el origen y el perihelio en el eje x.
    var xOrbita = el.a * (Math.cos(u) - el.e);
    var yOrbita = el.a * Math.sqrt(1 - el.e * el.e) * Math.sin(u);
    var cosArgumento = Math.cos(argumentoDelPerihelio * RADIANES), senArgumento = Math.sin(argumentoDelPerihelio * RADIANES);
    var cosNodo = Math.cos(el.Omega * RADIANES), senNodo = Math.sin(el.Omega * RADIANES);
    var cosInclinacion = Math.cos(el.I * RADIANES), senInclinacion = Math.sin(el.I * RADIANES);
    return {
      x: (cosArgumento * cosNodo - senArgumento * senNodo * cosInclinacion) * xOrbita
        + (-senArgumento * cosNodo - cosArgumento * senNodo * cosInclinacion) * yOrbita,
      y: (cosArgumento * senNodo + senArgumento * cosNodo * cosInclinacion) * xOrbita
        + (-senArgumento * senNodo + cosArgumento * cosNodo * cosInclinacion) * yOrbita,
      z: (senArgumento * senInclinacion) * xOrbita + (cosArgumento * senInclinacion) * yOrbita
    };
  }

  /** Precesión general en longitud desde J2000, en grados. */
  function precesion(t) {
    return (MODELO.precesion_segundos[0] * t + MODELO.precesion_segundos[1] * t * t) / 3600;
  }

  /**
   * Las longitudes eclípticas tropicales geocéntricas (0 a 360°) del Sol y de los siete planetas para t siglos TT desde
   * J2000: el vector Tierra-planeta, girado por la precesión.
   */
  function longitudesDeSolYPlanetas(t) {
    var p = precesion(t);
    var tierra = vectorHeliocentrico('tierra_luna', t);
    var longitudes = { sol: M.normalizarGrados(Math.atan2(-tierra.y, -tierra.x) / RADIANES + p) };
    C.PLANETAS.forEach(function (planeta) {
      var v = vectorHeliocentrico(planeta, t);
      longitudes[planeta] = M.normalizarGrados(Math.atan2(v.y - tierra.y, v.x - tierra.x) / RADIANES + p);
    });
    return longitudes;
  }

  return {
    anomaliaExcentrica: anomaliaExcentrica, usaTabla1En: usaTabla1En, vectorHeliocentrico: vectorHeliocentrico,
    precesion: precesion, longitudesDeSolYPlanetas: longitudesDeSolYPlanetas
  };
}));
