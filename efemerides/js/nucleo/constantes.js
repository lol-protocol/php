/*
 * Constantes del cálculo y las listas que salen del modelo (datos/estatico/modelo.json, cargado como EfemeridesDatos desde
 * datos/generado/modelo.js). Todo lo demás del núcleo las lee de aquí.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('../../datos/generado/modelo.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    raiz.EfemeridesNucleo.constantes = fabrica(raiz.EfemeridesDatos);
  }
}(typeof self !== 'undefined' ? self : this, function (MODELO) {
  'use strict';

  return {
    MODELO: MODELO,
    RADIANES_POR_GRADO: Math.PI / 180,
    /** El día juliano de las 12 h TT del 1 de enero de 2000. */
    J2000: 2451545.0,
    DIAS_POR_SIGLO: 36525,
    /** Rango admitido (año astronómico): lo que cubren las tablas del JPL. */
    ANIO_MINIMO: -3000,
    ANIO_MAXIMO: 3000,
    CALENDARIOS: ['juliano', 'gregoriano'],
    SISTEMAS: ['tropical', 'sideral'],
    CUERPOS: MODELO.cuerpos.slice(),
    /** Los siete planetas (los cuerpos sin el Sol ni la Luna), en el orden en que se calculan. */
    PLANETAS: ['mercurio', 'venus', 'marte', 'jupiter', 'saturno', 'urano', 'neptuno'],
    SIGNOS: MODELO.signos.slice(),
    FASES: MODELO.fases.slice(),
    /** El día juliano de 1582-10-15 (gregoriano): el primer día de la reforma. */
    JD_REFORMA: 2299160.5
  };
}));
