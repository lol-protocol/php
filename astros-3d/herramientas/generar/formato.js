'use strict';

// Formato de números y horas para las tablas: coma decimal, punto de miles, superíndices.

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
  const mantisa = valor / Math.pow(10, exp);
  const exponente = String(exp).split('').map(c => SUPERINDICE[c]).join('');
  return numero(mantisa, 2) + ' × 10' + exponente;
}

function horas(valor) {
  // Periodo de rotación: negativo = retrógrado. Se muestra en horas y, si pasa de dos días, en días.
  const abs = Math.abs(valor);
  const texto = abs >= 48 ? numero(abs / 24, 2) + ' d' : numero(abs, abs < 10 ? 2 : 1) + ' h';
  return (valor < 0 ? '−' : '') + texto;
}

module.exports = { numero, cientifico, horas };
