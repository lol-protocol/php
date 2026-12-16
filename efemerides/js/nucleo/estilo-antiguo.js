/*
 * El año de «estilo antiguo»: en varios lugares el año empezaba el 25 de marzo (Inglaterra y sus colonias hasta 1751, Escocia hasta
 * 1599), así que de enero al 24 de marzo se seguía en el año anterior y los documentos anotaban una doble fecha («1731/32»).
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./validacion.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    raiz.EfemeridesNucleo.estiloAntiguo = fabrica(raiz.EfemeridesNucleo.validacion);
  }
}(typeof self !== 'undefined' ? self : this, function (V) {
  'use strict';

  /** El año de «estilo antiguo» solo existe desde el año 1 d. C.; el mes y el día, como en validarFecha (que no mira si existe). */
  function comprobarFechaDeEstiloAntiguo(anio, mes, dia) {
    V.comprobarEntero(anio, 'anio');
    V.comprobarEntero(mes, 'mes');
    V.comprobarEntero(dia, 'dia');
    if (anio < 1) throw new RangeError('el año de estilo antiguo solo existe desde el año 1 d. C., no ' + anio);
    V.comprobarMes(mes);
    V.comprobarDiaDelMes(dia);
  }

  /** ¿Es una fecha anterior al 25 de marzo? (El año de «estilo antiguo» empezaba ese día.) */
  function antesDel25DeMarzo(mes, dia) {
    return mes < 3 || (mes === 3 && dia < 25);
  }

  /**
   * El año moderno de una fecha escrita en «estilo antiguo», con el año empezando el 25 de marzo: el 1 de febrero de «1731» es,
   * para el calendario de hoy, el 1 de febrero de 1732. Del 25 de marzo al 31 de diciembre, el año es el mismo.
   */
  function anioDeEstiloAntiguo(anio, mes, dia) {
    comprobarFechaDeEstiloAntiguo(anio, mes, dia);
    return antesDel25DeMarzo(mes, dia) ? anio + 1 : anio;
  }

  /**
   * La doble fecha con que se anotaban los días de enero al 24 de marzo (1731/32), o null si la fecha no la lleva. Solo
   * tiene sentido para fechas del calendario juliano escritas en un lugar donde el año empezaba el 25 de marzo.
   */
  function dobleFecha(anio, mes, dia) {
    comprobarFechaDeEstiloAntiguo(anio, mes, dia);
    if (!antesDel25DeMarzo(mes, dia)) return null;
    var siguiente = anio + 1;
    var dosCifras = ('0' + (((siguiente % 100) + 100) % 100)).slice(-2);
    return anio + '/' + (siguiente % 100 === 0 ? siguiente : dosCifras);
  }

  return { anioDeEstiloAntiguo: anioDeEstiloAntiguo, dobleFecha: dobleFecha };
}));
