/* Cómo se escriben los grados, los signos y las fechas en la página. */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./textos.js'));
  } else {
    raiz.EfemeridesPaginaModulos = raiz.EfemeridesPaginaModulos || {};
    raiz.EfemeridesPaginaModulos.formato = fabrica(raiz.EfemeridesPaginaModulos.textos);
  }
}(typeof self !== 'undefined' ? self : this, function (TEXTOS) {
  'use strict';

  /** Los nombres (con símbolo) de una lista de ids de signos, unidos con una flecha: «♑ Capricornio → ♒ Acuario». */
  function nombresDeSignos(ids) { return ids.map(function (id) { return TEXTOS.SIGNOS[id]; }).join(' → '); }

  /** El nombre de un signo sin su símbolo. */
  function nombreSinSimbolo(id) { return TEXTOS.SIGNOS[id].replace(/^\S+ /, ''); }

  /** ¿Es un campo sin escribir? */
  function estaVacio(valor) { return valor === undefined || valor === null || String(valor).trim() === ''; }

  /**
   * El número que escribió la persona, con coma o punto decimal y con «-» o «−» (el signo que se copia de un texto); NaN si no es
   * un número. Los campos son de texto: uno de tipo number, con el navegador en es-CO o en-US, tira la coma y «4,7» queda en 47.
   */
  function numero(texto) {
    var limpio = String(texto).trim().replace('\u2212', '-').replace(',', '.');
    return /^[+-]?(\d+(\.\d*)?|\.\d+)$/.test(limpio) ? Number(limpio) : NaN;
  }

  /** El entero escrito solo con dígitos; NaN si no lo es («2,7», «1.987», «0x10», «1e3»). */
  function entero(texto) {
    var limpio = String(texto).trim();
    return /^\d+$/.test(limpio) ? Number(limpio) : NaN;
  }

  /** El número con coma decimal, como se escribe en español. */
  function conComa(x) { return String(x).replace('.', ','); }

  /** «1987 d. C.», o «44 a. C.» desde el año astronómico (el 0 es el 1 a. C.). */
  function anioTexto(anio) { return anio > 0 ? anio + ' d. C.' : (1 - anio) + ' a. C.'; }

  /** Un número de horas con su signo y coma decimal: «−5», «+5,5», «0». */
  function conSigno(horas) { return (horas > 0 ? '+' : horas < 0 ? '−' : '') + conComa(Math.abs(horas)); }

  function grados(x) { return conComa(x.toFixed(2)) + '°'; }

  /**
   * Un grado dentro de su signo (0 a 30) o una longitud (0 a 360), con dos decimales. Redondear 29,996° da «30,00°» y 359,996°
   * da «360,00°», que no existen: se muestra el último valor que sí (29,99° / 359,99°), sin pasarse del límite.
   */
  function gradosHasta(x, tope) {
    var redondeado = Number(x.toFixed(2));
    return grados(redondeado >= tope ? tope - 0.01 : x);
  }

  /** «27 de enero de 1987 d. C.» (el año astronómico 0 o negativo se escribe como «a. C.»). */
  function fechaTexto(fecha) {
    return fecha.dia + ' de ' + TEXTOS.MESES[fecha.mes - 1] + ' de ' + anioTexto(fecha.anio);
  }

  return {
    estaVacio: estaVacio, numero: numero, entero: entero, conComa: conComa, anioTexto: anioTexto, conSigno: conSigno, nombresDeSignos: nombresDeSignos, nombreSinSimbolo: nombreSinSimbolo,
    grados: grados, gradosHasta: gradosHasta, fechaTexto: fechaTexto
  };
}));
