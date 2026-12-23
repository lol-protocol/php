/* Lo que la página avisa sobre el calendario elegido: la nota de la reforma de 1582 y cuándo ofrecer el estilo antiguo. */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('../efemerides.js'), require('./leer-fecha.js'));
  } else {
    raiz.EfemeridesPaginaModulos = raiz.EfemeridesPaginaModulos || {};
    raiz.EfemeridesPaginaModulos.avisosDeCalendario = fabrica(raiz.Efemerides, raiz.EfemeridesPaginaModulos.leerFecha);
  }
}(typeof self !== 'undefined' ? self : this, function (E, LEER) {
  'use strict';

  /**
   * El último año escrito con doble fecha: el 24 de marzo de 1750 fue el último día del año 1750 en Inglaterra y sus colonias,
   * y el siguiente, 25 de marzo, ya contó 1751 (la ley de 1751 hizo que 1752 empezara el 1 de enero). Después no se usó.
   */
  var ULTIMO_ANIO_ANTIGUO = 1750;

  /** ¿Pudo escribirse esta fecha (la de leerFecha) con doble fecha? Solo con el calendario juliano y entre los años 1 y 1750. */
  function enEpocaDeEstiloAntiguo(fecha) {
    return fecha.calendario === 'juliano' && fecha.anio >= 1 && fecha.anio <= ULTIMO_ANIO_ANTIGUO;
  }

  /**
   * ¿Tiene sentido ofrecer «el año empezaba el 25 de marzo»? Solo con el calendario juliano, de enero al 24 de marzo (el
   * resto del año no cambia) y entre los años 1 y 1750 (después, ningún lugar lo usó). Con una fecha que no se pueda leer, no.
   */
  function estiloAntiguoDisponible(valores) {
    try {
      var f = LEER.leerFecha(valores);
      return enEpocaDeEstiloAntiguo(f) && E.anioDeEstiloAntiguo(f.anio, f.mes, f.dia) !== f.anio;
    } catch (e) {
      return false;
    }
  }

  /** Un aviso sobre el calendario elegido, o cadena vacía si no hace falta ninguno. */
  function notaDelCalendario(valores) {
    try {
      var f = LEER.leerFecha(valores);
      var jd = E.diaJuliano(f.anio, f.mes, f.dia, f.calendario);
      if (f.calendario === 'gregoriano' && jd < E.JD_REFORMA) {
        return 'Esa fecha es anterior a la reforma de 1582: el calendario gregoriano se aplica hacia atrás, como lo hacen los astrónomos. Si el documento es de la época, lo normal es que use el juliano.';
      }
      if (f.calendario === 'juliano' && jd >= E.JD_REFORMA) {
        return 'El calendario juliano siguió en uso en muchos lugares después de 1582. Si el documento es de un país que ya usaba el gregoriano, elige este.';
      }
    } catch (e) {
      return '';
    }
    return '';
  }

  return {
    ULTIMO_ANIO_ANTIGUO: ULTIMO_ANIO_ANTIGUO,
    enEpocaDeEstiloAntiguo: enEpocaDeEstiloAntiguo,
    estiloAntiguoDisponible: estiloAntiguoDisponible,
    notaDelCalendario: notaDelCalendario
  };
}));
