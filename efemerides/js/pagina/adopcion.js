/*
 * La tabla de desde cuándo rige el gregoriano en cada lugar: ordena los lugares de datos/generado/adopcion.js por su primer
 * día gregoriano y redacta las fechas. Sin DOM: corre en el navegador (<script>) y en Node.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('../efemerides.js'), require('./formato.js'));
  } else {
    raiz.EfemeridesPaginaModulos = raiz.EfemeridesPaginaModulos || {};
    var m = raiz.EfemeridesPaginaModulos;
    m.adopcion = fabrica(raiz.Efemerides, m.formato);
  }
}(typeof self !== 'undefined' ? self : this, function (E, F) {
  'use strict';

  function diaDelCambio(lugar) { return E.diaJuliano(lugar.primero.anio, lugar.primero.mes, lugar.primero.dia, 'gregoriano'); }

  /** Lo último antes del cambio: la fecha juliana o, si no se venía del juliano, el nombre del calendario. */
  function antesDe(lugar) { return lugar.ultimo ? F.fechaTexto(lugar.ultimo) + ' (juliano)' : 'Calendario ' + lugar.antes.charAt(0).toLowerCase() + lugar.antes.slice(1); }

  /** Una fila por lugar, del cambio más antiguo al más reciente: { lugar, antes, primero, nota }. */
  function filasDeAdopcion(datos) {
    return datos.lugares.slice().sort(function (a, b) { return diaDelCambio(a) - diaDelCambio(b); }).map(function (l) {
      return { lugar: l.lugar, antes: antesDe(l), primero: F.fechaTexto(l.primero), nota: l.nota || '' };
    });
  }

  return { filasDeAdopcion: filasDeAdopcion };
}));
