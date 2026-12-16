/*
 * Calendarios juliano y gregoriano: día juliano, fecha de un día juliano, validación y conversión entre calendarios. Los
 * algoritmos son los del capítulo 7 de «Astronomical Algorithms» de Meeus.
 *
 * Años: se usa el año astronómico, el que tiene año 0 (1 a. C. = 0, 2 a. C. = -1). anioAstronomico() lo convierte desde «a. C.».
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./constantes.js'), require('./validacion.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    raiz.EfemeridesNucleo.calendario = fabrica(raiz.EfemeridesNucleo.constantes, raiz.EfemeridesNucleo.validacion);
  }
}(typeof self !== 'undefined' ? self : this, function (C, V) {
  'use strict';

  /** Año astronómico desde un año «a. C.» o «d. C.»: 1 a. C. es el año 0. */
  function anioAstronomico(anio, era) {
    V.comprobarEntero(anio, 'anio');
    if (anio < 1) throw new RangeError('anio debe ser 1 o más (la era se indica aparte)');
    if (era === 'dC') return anio;
    if (era === 'aC') return 1 - anio;
    throw new RangeError("era debe ser 'aC' o 'dC', no '" + era + "'");
  }

  /** El día juliano (a las 0 h UT del día dado; con decimales en el día, la hora) de una fecha de un calendario. */
  function diaJuliano(anio, mes, dia, calendario) {
    V.comprobarCalendario(calendario);
    V.comprobarEntero(anio, 'anio');
    V.comprobarEntero(mes, 'mes');
    V.comprobarMes(mes);
    V.comprobarNumero(dia, 'dia');
    // Enero y febrero cuentan como los meses 13 y 14 del año anterior.
    var anioDeCuenta = mes <= 2 ? anio - 1 : anio;
    var mesDeCuenta = mes <= 2 ? mes + 12 : mes;
    var correccionGregoriana = 0;
    if (calendario === 'gregoriano') {
      var siglos = Math.floor(anioDeCuenta / 100);
      correccionGregoriana = 2 - siglos + Math.floor(siglos / 4);
    }
    return Math.floor(365.25 * (anioDeCuenta + 4716)) + Math.floor(30.6001 * (mesDeCuenta + 1)) + dia + correccionGregoriana - 1524.5;
  }

  /** La fecha de un día juliano en un calendario: {anio, mes, dia} con el día fraccionario. */
  function fechaDeDiaJuliano(jd, calendario) {
    V.comprobarCalendario(calendario);
    V.comprobarNumero(jd, 'jd');
    var diaEntero = Math.floor(jd + 0.5);
    var fraccionDeDia = jd + 0.5 - diaEntero;
    var diaJulianizado = diaEntero;
    if (calendario === 'gregoriano') {
      var siglosGregorianos = Math.floor((diaEntero - 1867216.25) / 36524.25);
      diaJulianizado = diaEntero + 1 + siglosGregorianos - Math.floor(siglosGregorianos / 4);
    }
    var diaDesdeMarzo = diaJulianizado + 1524;
    var anioDeCuenta = Math.floor((diaDesdeMarzo - 122.1) / 365.25);
    var diasDelAnio = Math.floor(365.25 * anioDeCuenta);
    var mesDeCuenta = Math.floor((diaDesdeMarzo - diasDelAnio) / 30.6001);
    var dia = diaDesdeMarzo - diasDelAnio - Math.floor(30.6001 * mesDeCuenta) + fraccionDeDia;
    var mes = mesDeCuenta < 14 ? mesDeCuenta - 1 : mesDeCuenta - 13;
    return { anio: mes > 2 ? anioDeCuenta - 4716 : anioDeCuenta - 4715, mes: mes, dia: dia };
  }

  /**
   * Comprueba que la fecha existe en ese calendario (el 29 de febrero de 1900 existe en el juliano y no en el
   * gregoriano; el 31 de abril no existe en ninguno) y que cae en el rango que cubren las tablas. Devuelve el
   * día juliano de sus 0 h, o lanza RangeError / TypeError.
   */
  function validarFecha(anio, mes, dia, calendario) {
    V.comprobarCalendario(calendario);
    V.comprobarEntero(anio, 'anio');
    V.comprobarEntero(mes, 'mes');
    V.comprobarEntero(dia, 'dia');
    if (anio < C.ANIO_MINIMO || anio > C.ANIO_MAXIMO) {
      throw new RangeError('anio debe estar entre ' + C.ANIO_MINIMO + ' y ' + C.ANIO_MAXIMO + ' (año astronómico), no ' + anio);
    }
    V.comprobarMes(mes);
    V.comprobarDiaDelMes(dia);
    var jd = diaJuliano(anio, mes, dia, calendario);
    var deVuelta = fechaDeDiaJuliano(jd, calendario);
    if (deVuelta.anio !== anio || deVuelta.mes !== mes || deVuelta.dia !== dia) {
      throw new RangeError('el ' + dia + '/' + mes + '/' + anio + ' no existe en el calendario ' + calendario);
    }
    return jd;
  }

  /** La misma fecha en el otro calendario (o en el mismo: la devuelve igual). */
  function convertirFecha(anio, mes, dia, desde, hacia) {
    var jd = validarFecha(anio, mes, dia, desde);
    var fecha = fechaDeDiaJuliano(jd, hacia);
    return { anio: fecha.anio, mes: fecha.mes, dia: Math.round(fecha.dia) };
  }

  /**
   * Los límites del cálculo en día juliano. Cubren el primer día de ANIO_MINIMO y el último de ANIO_MAXIMO en los dos
   * calendarios (que ahí se llevan decenas de días), y dos o tres días más para la hora y el huso (hasta 14 h).
   */
  var JD_MINIMO = Math.min(diaJuliano(C.ANIO_MINIMO, 1, 1, 'juliano'), diaJuliano(C.ANIO_MINIMO, 1, 1, 'gregoriano')) - 2;
  var JD_MAXIMO = Math.max(diaJuliano(C.ANIO_MAXIMO, 12, 31, 'juliano'), diaJuliano(C.ANIO_MAXIMO, 12, 31, 'gregoriano')) + 3;

  /** Lanza si el día juliano no es un número o cae fuera del rango que cubren las tablas. */
  function comprobarDiaJulianoEnRango(jd) {
    if (typeof jd !== 'number' || !isFinite(jd)) throw new TypeError('jd debe ser un número');
    if (jd < JD_MINIMO || jd > JD_MAXIMO) {
      throw new RangeError('la fecha debe estar entre los años ' + C.ANIO_MINIMO + ' y ' + C.ANIO_MAXIMO);
    }
  }

  return {
    JD_MINIMO: JD_MINIMO,
    JD_MAXIMO: JD_MAXIMO,
    anioAstronomico: anioAstronomico,
    diaJuliano: diaJuliano,
    fechaDeDiaJuliano: fechaDeDiaJuliano,
    validarFecha: validarFecha,
    convertirFecha: convertirFecha,
    comprobarDiaJulianoEnRango: comprobarDiaJulianoEnRango
  };
}));
