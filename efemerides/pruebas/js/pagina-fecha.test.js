'use strict';

// La lógica de index.html (js/pagina.js) sin navegador, la entrada: leer y validar la fecha, la nota del calendario, la casilla del estilo antiguo y cómo se escriben los grados.

const test = require('node:test');
const assert = require('node:assert/strict');
const { P, base, con } = require('./ayudas-pagina.js');

test('leerFecha: pasa «a. C.» al año astronómico y rechaza lo que no es un año entero', () => {
  assert.deepEqual(P.leerFecha(con({ anio: '44', era: 'aC', mes: '3', dia: '15', calendario: 'juliano' })), { anio: -43, mes: 3, dia: 15, calendario: 'juliano' });
  assert.equal(P.leerFecha(con({ anio: '1', era: 'aC' })).anio, 0);
  for (const malo of ['', '  ', 'abc', '1987.5', '0', '-5', '1e400']) {
    assert.throws(() => P.leerFecha(con({ anio: malo })), RangeError, `año «${malo}»`);
  }
  assert.throws(() => P.leerFecha(con({ anio: '3001' })), /3001 a\. C\. y 3000 d\. C\./);
  assert.equal(P.leerFecha(con({ anio: '3001', era: 'aC' })).anio, -3000);
  assert.throws(() => P.leerFecha(con({ dia: '0' })), RangeError);
  assert.throws(() => P.leerFecha(con({ dia: '32' })), RangeError);
  assert.throws(() => P.leerFecha(con({ dia: '1.5' })), RangeError);
  assert.throws(() => P.leerFecha(con({ mes: '13' })), RangeError);
  assert.throws(() => P.leerFecha(con({ era: 'x' })), RangeError);
});

test('notaDelCalendario: avisa del gregoriano hacia atrás y del juliano después de la reforma', () => {
  assert.match(P.notaDelCalendario(con({ anio: '1066', mes: '10', dia: '14' })), /anterior a la reforma de 1582/);
  assert.match(P.notaDelCalendario(con({ anio: '1900', calendario: 'juliano' })), /siguió en uso/);
  assert.equal(P.notaDelCalendario(con({ anio: '1066', mes: '10', dia: '14', calendario: 'juliano' })), '');
  assert.equal(P.notaDelCalendario(base), '');
  assert.equal(P.notaDelCalendario(con({ anio: 'abc' })), ''); // un año inválido no avisa de nada: el error sale al calcular
  // El borde de la reforma: el 14 de octubre de 1582 gregoriano aún es «hacia atrás» y el 15 no.
  assert.match(P.notaDelCalendario(con({ anio: '1582', mes: '10', dia: '14' })), /reforma/);
  assert.equal(P.notaDelCalendario(con({ anio: '1582', mes: '10', dia: '15' })), '');
});

test('estiloAntiguoDisponible: solo con el calendario juliano y de enero al 24 de marzo', () => {
  const j = (mes, dia) => con({ calendario: 'juliano', anio: '1731', mes: String(mes), dia: String(dia) });
  assert.equal(P.estiloAntiguoDisponible(j(2, 1)), true);
  assert.equal(P.estiloAntiguoDisponible(j(1, 1)), true);
  assert.equal(P.estiloAntiguoDisponible(j(3, 24)), true);
  assert.equal(P.estiloAntiguoDisponible(j(3, 25)), false);
  assert.equal(P.estiloAntiguoDisponible(j(12, 31)), false);
  assert.equal(P.estiloAntiguoDisponible({ ...j(2, 1), calendario: 'gregoriano' }), false);
  assert.equal(P.estiloAntiguoDisponible({ ...j(2, 1), anio: 'abc' }), false);
});

test('el estilo antiguo solo se ofrece de 1 a 1750: antes y después no hay doble fecha ni casilla', () => {
  const j = (anio, mes = '2', dia = '1') => con({ calendario: 'juliano', anio: String(anio), mes, dia });
  assert.equal(P.ULTIMO_ANIO_ANTIGUO, 1750);
  assert.equal(P.estiloAntiguoDisponible(j(1750)), true);
  assert.equal(P.estiloAntiguoDisponible(j(1751)), false);
  assert.equal(P.estiloAntiguoDisponible(j(1900)), false);
  assert.equal(P.estiloAntiguoDisponible(j(3000)), false);
  assert.equal(P.estiloAntiguoDisponible(j(1)), true);
  assert.equal(P.estiloAntiguoDisponible(con({ calendario: 'juliano', anio: '44', era: 'aC', mes: '3', dia: '15' })), false); // 44 a. C.: no hay año de estilo antiguo
  // Un febrero juliano de 1900 (Rusia, Grecia) no lleva doble fecha: no se advierte nada ni se ofrece la casilla.
  const r = P.calcular(j(1900));
  assert.equal(r.dobleFecha, null);
  assert.doesNotMatch(r.equivalente, /doble fecha/);
  assert.match(P.calcular(j(1750)).equivalente, /doble fecha \(1750\/51\)/);
  // Una casilla marcada que ya no corresponde se ignora, también en los extremos (3000 pasaría a 3001).
  assert.equal(P.calcular({ ...j(3000), estiloAntiguo: true }).estiloAntiguo, false);
  assert.equal(P.calcular({ ...j(1900), estiloAntiguo: true }).estiloAntiguo, false);
});

test('un grado que redondea a 30 o una longitud que redondea a 360 no se muestran así', () => {
  assert.equal(P.gradosHasta(29.996, 30), '29,99°');
  assert.equal(P.gradosHasta(29.9951, 30), '29,99°');
  assert.equal(P.gradosHasta(29.994, 30), '29,99°');
  assert.equal(P.gradosHasta(29.99, 30), '29,99°');
  assert.equal(P.gradosHasta(12.346, 30), '12,35°'); // el redondeo normal no cambia
  assert.equal(P.gradosHasta(0, 30), '0,00°');
  assert.equal(P.gradosHasta(0.285, 30), P.grados(0.285));
  assert.equal(P.gradosHasta(359.9999, 360), '359,99°');
  assert.equal(P.gradosHasta(359.004, 360), '359,00°');
  // Ninguna fila de la página llega a 30,00° ni a 360,00°: se barre un mes de cada signo.
  for (let m = 1; m <= 12; m++) for (let d = 1; d <= 28; d++) {
    for (const f of P.calcular(con({ anio: '2001', mes: String(m), dia: String(d) })).filas) {
      assert.notEqual(f.grado, '30,00°', `${f.astro} ${d}/${m}`);
      assert.notEqual(f.longitud, '360,00°', `${f.astro} ${d}/${m}`);
    }
  }
});
