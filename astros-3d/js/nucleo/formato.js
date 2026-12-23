/*
 * Cómo se escriben los números de los astros: coma decimal, punto de miles, superíndices y unidades. Lo usan la ficha del
 * visor (js/visor/formato-ficha.js) y las tablas (herramientas/generar/), así que los dos muestran siempre la misma cifra.
 * Funciones puras: corren en el navegador (<script>, como AstrosFormato) y en Node (require).
 */
(function (raiz) {
  'use strict';

  // Número con coma decimal y punto de miles, como en el resto del repo.
  function numero(valor, decimales) {
    const partes = valor.toFixed(decimales).split('.');
    const enteros = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return decimales > 0 ? enteros + ',' + partes[1] : enteros;
  }

  // Notación científica con superíndices: 5,97 × 10²⁴.
  const SUPERINDICE = { '-': '⁻', '0': '⁰', '1': '¹', '2': '²', '3': '³', '4': '⁴', '5': '⁵', '6': '⁶', '7': '⁷', '8': '⁸', '9': '⁹' };
  function cientifico(valor) {
    let exp = Math.floor(Math.log10(Math.abs(valor)));
    // 9,996 × 10²² con dos decimales daría «10,00 × 10²²»: es 1,00 × 10²³.
    if (Math.abs(valor / Math.pow(10, exp)).toFixed(2) === '10.00') exp++;
    const exponente = String(exp).split('').map(c => SUPERINDICE[c]).join('');
    return numero(valor / Math.pow(10, exp), 2) + ' × 10' + exponente;
  }

  // Periodo de rotación: negativo = retrógrado. Se muestra en horas y, si pasa de dos días, en días.
  function horas(valor) {
    const abs = Math.abs(valor);
    const texto = abs >= 48 ? numero(abs / 24, 2) + ' d' : numero(abs, abs < 10 ? 2 : 1) + ' h';
    return (valor < 0 ? '−' : '') + texto;
  }

  // Radio y masa de una estrella en radios y masas del Sol (sin la unidad): menos decimales cuanto mayor es.
  function radioSolar(valor) {
    return numero(valor, valor < 10 ? 2 : valor < 100 ? 1 : 0);
  }

  function masaSolar(valor) {
    return numero(valor, valor < 10 ? 2 : 1);
  }

  // Distancia de una estrella, { valor, unidad }: «1 UA» o «8,6 años luz».
  function distanciaDeEstrella(distancia) {
    if (distancia.unidad === 'UA') return numero(distancia.valor, 0) + ' UA';
    return numero(distancia.valor, Number.isInteger(distancia.valor) ? 0 : 1) + ' años luz';
  }

  const API = {
    numero: numero,
    cientifico: cientifico,
    horas: horas,
    radioSolar: radioSolar,
    masaSolar: masaSolar,
    distanciaDeEstrella: distanciaDeEstrella
  };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = API;
  } else {
    raiz.AstrosFormato = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
