/*
 * Lee la fecha como la entrega el formulario (texto) y la valida. Los mensajes de error están escritos para mostrarse a la
 * persona, no para quien programa.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('../efemerides.js'));
  } else {
    raiz.EfemeridesPaginaModulos = raiz.EfemeridesPaginaModulos || {};
    raiz.EfemeridesPaginaModulos.leerFecha = fabrica(raiz.Efemerides);
  }
}(typeof self !== 'undefined' ? self : this, function (E) {
  'use strict';

  function esEnteroEnRango(numero, minimo, maximo) {
    return isFinite(numero) && Math.floor(numero) === numero && numero >= minimo && numero <= maximo;
  }

  /**
   * La fecha tal como la escribió la persona: { anio (astronómico), mes, dia, calendario }. Lanza RangeError, con un mensaje
   * para mostrar, si no es un número entero o si cae fuera del rango.
   */
  function leerFecha(valores) {
    var anioTexto = String(valores.anio === undefined || valores.anio === null ? '' : valores.anio).trim();
    var anio = Number(anioTexto);
    if (anioTexto === '' || !esEnteroEnRango(anio, 1, Infinity)) {
      throw new RangeError('Escribe el año como un número entero desde 1 (el «a. C.» se elige en «Era»).');
    }
    var era = valores.era === undefined ? 'dC' : valores.era;
    if (era !== 'dC' && era !== 'aC') throw new RangeError("La era debe ser 'dC' o 'aC'.");
    if (anio > (era === 'aC' ? 3001 : 3000)) throw new RangeError('El año debe estar entre 3001 a. C. y 3000 d. C.');
    var dia = Number(valores.dia);
    var mes = Number(valores.mes);
    if (!esEnteroEnRango(dia, 1, 31)) throw new RangeError('El día debe ser un número entero de 1 a 31.');
    if (!esEnteroEnRango(mes, 1, 12)) throw new RangeError('El mes debe estar entre 1 y 12.');
    var calendario = valores.calendario === undefined ? 'gregoriano' : valores.calendario;
    return { anio: E.anioAstronomico(anio, era), mes: mes, dia: dia, calendario: calendario };
  }

  return { leerFecha: leerFecha };
}));
