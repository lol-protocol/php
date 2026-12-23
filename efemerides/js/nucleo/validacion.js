/*
 * Las comprobaciones de entrada del núcleo. Todas lanzan TypeError si el tipo no es el esperado y RangeError si el valor
 * no está en el conjunto o el rango; los mensajes dicen qué se esperaba para que se puedan mostrar tal cual.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./constantes.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    raiz.EfemeridesNucleo.validacion = fabrica(raiz.EfemeridesNucleo.constantes);
  }
}(typeof self !== 'undefined' ? self : this, function (C) {
  'use strict';

  function esFinito(valor) { return typeof valor === 'number' && isFinite(valor); }

  function comprobarCalendario(calendario) {
    if (C.CALENDARIOS.indexOf(calendario) === -1) {
      throw new RangeError("calendario debe ser 'juliano' o 'gregoriano', no '" + calendario + "'");
    }
  }

  function comprobarSistema(sistema) {
    if (C.SISTEMAS.indexOf(sistema) === -1) {
      throw new RangeError("sistema debe ser 'tropical' o 'sideral', no '" + sistema + "'");
    }
  }

  function comprobarNumero(valor, nombre) {
    if (!esFinito(valor)) throw new TypeError(nombre + ' debe ser un número finito');
  }

  function comprobarEntero(valor, nombre) {
    if (!esFinito(valor) || Math.floor(valor) !== valor) throw new TypeError(nombre + ' debe ser un entero');
  }

  /** Los tres números de una fecha de calendario son enteros (no mira su rango ni si la fecha existe). */
  function comprobarFechaEntera(anio, mes, dia) {
    comprobarEntero(anio, 'anio');
    comprobarEntero(mes, 'mes');
    comprobarEntero(dia, 'dia');
  }

  function comprobarMes(mes) {
    if (mes < 1 || mes > 12) throw new RangeError('mes debe estar entre 1 y 12, no ' + mes);
  }

  function comprobarDiaDelMes(dia) {
    if (dia < 1 || dia > 31) throw new RangeError('dia debe estar entre 1 y 31, no ' + dia);
  }

  /** Un número finito dentro de [minimo, maximo]; el mensaje lo arma quien llama, que sabe qué unidad es. */
  function comprobarEnRango(valor, minimo, maximo, mensaje) {
    if (!esFinito(valor) || valor < minimo || valor > maximo) throw new RangeError(mensaje);
  }

  return {
    esFinito: esFinito,
    comprobarCalendario: comprobarCalendario,
    comprobarSistema: comprobarSistema,
    comprobarNumero: comprobarNumero,
    comprobarEntero: comprobarEntero,
    comprobarFechaEntera: comprobarFechaEntera,
    comprobarMes: comprobarMes,
    comprobarDiaDelMes: comprobarDiaDelMes,
    comprobarEnRango: comprobarEnRango
  };
}));
