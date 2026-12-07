'use strict';

// La lógica de index.html (js/pagina.js) sin navegador: leer, validar, calcular y redactar.

const test = require('node:test');
const assert = require('node:assert/strict');

const E = require('../js/efemerides.js');
const P = require('../js/pagina.js');

const base = { anio: '1987', mes: '1', dia: '27', era: 'dC', calendario: 'gregoriano', hora: '', zona: '0', sistema: 'tropical', estiloAntiguo: false };
const con = (cambios) => ({ ...base, ...cambios });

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

test('calcular: una fila por astro, con signos, grado y longitud ya redactados', () => {
  const r = P.calcular(base);
  assert.equal(r.titulo, '27 de enero de 1987 d. C. (gregoriano)');
  assert.match(r.equivalente, /^Zodiaco tropical\. En el calendario juliano es el 14 de enero de 1987 d\. C\.$/);
  assert.deepEqual(r.filas.map((f) => f.id), E.CUERPOS);
  const sol = r.filas[0];
  assert.equal(sol.astro, 'Sol');
  assert.equal(sol.signos, '♒ Acuario');
  assert.match(sol.grado, /^\d{1,2},\d{2}°$/);
  assert.match(r.luna, /^Luna: .+, iluminada al \d+ %\. Sin hora/);
  assert.equal(r.estiloAntiguo, false);
});

test('calcular: con hora, el título dice la hora y la Luna ya no dice «sin hora»', () => {
  const r = P.calcular(con({ hora: '14.5', zona: '-5' }));
  assert.match(r.titulo, /, a las 14,5 h$/);
  assert.doesNotMatch(r.luna, /Sin hora/);
  assert.ok(r.filas.every((f) => !f.signos.includes('→')));
});

test('calcular: sin hora, la Luna puede salir con dos signos unidos por una flecha', () => {
  let con2 = 0;
  for (let d = 1; d <= 28; d++) {
    const f = P.calcular(con({ anio: '2024', mes: '2', dia: String(d) })).filas.find((x) => x.id === 'luna');
    if (f.signos.includes('→')) con2++;
  }
  assert.ok(con2 >= 10, `con2=${con2}`);
});

test('calcular: sideral cambia el signo del Sol de un día cercano al equinoccio', () => {
  const tropical = P.calcular(con({ anio: '2024', mes: '4', dia: '1' })).filas[0].signos;
  const sideral = P.calcular(con({ anio: '2024', mes: '4', dia: '1', sistema: 'sideral' })).filas[0].signos;
  assert.equal(tropical, '♈ Aries');
  assert.equal(sideral, '♓ Piscis');
});

test('calcular: Mercurio el 4 de enero de 1970 sale con sus dos signos', () => {
  const m = P.calcular(con({ anio: '1970', mes: '1', dia: '4' })).filas.find((f) => f.id === 'mercurio');
  assert.equal(m.signos, '♑ Capricornio → ♒ Acuario');
});

test('calcular: un astro dudoso (a menos de su incertidumbre del límite) trae un aviso, y uno firme no', () => {
  // El Sol a 0,01° de Aries: el equinoccio de marzo de 2000 fue el día 20 hacia las 7:35 UT.
  const jd = E.diaJuliano(2000, 3, 20, 'gregoriano') + 7.55 / 24;
  const sol = E.posiciones(jd).cuerpos.sol;
  assert.ok(sol.dudoso, `el sol a ${sol.margen_grados}°`);
  const r = P.calcular(con({ anio: '2000', mes: '3', dia: '20', hora: '7.55' }));
  const f = r.filas[0];
  assert.match(f.aviso, /^Muy cerca del límite con (Piscis|Aries) \(a 0,0\d°; el cálculo tiene ±0,03°\): podría ser (Piscis|Aries)\.$/);
  // Un día cualquiera: nadie dudoso salvo por azar; la fila del Sol a mitad de Acuario no avisa.
  assert.equal(P.calcular(base).filas[0].aviso, '');
  // Si el vecino ya está entre los signos posibles del día, no hace falta el aviso: el 1 de octubre de 1990 Venus
  // cambia de Virgo a Libra (a 0,006° del límite al mediodía, dudoso) y la fila ya muestra los dos signos.
  const dia = P.calcular(con({ anio: '1990', mes: '10', dia: '1' }));
  assert.equal(dia.resultado.cuerpos.venus.dudoso, true);
  const venus = dia.filas.find((x) => x.id === 'venus');
  assert.equal(venus.signos, '♍ Virgo → ♎ Libra');
  assert.equal(venus.aviso, '');
});

test('calcular: estilo antiguo cambia la fecha calculada y lo dice; sin la casilla advierte de la doble fecha', () => {
  const v = con({ calendario: 'juliano', anio: '1731', mes: '2', dia: '1' });
  const sin = P.calcular(v);
  assert.equal(sin.estiloAntiguo, false);
  assert.equal(sin.dobleFecha, '1731/32');
  assert.match(sin.equivalente, /doble fecha \(1731\/32\)/);
  assert.match(sin.equivalente, /marca «El año empezaba el 25 de marzo»/);
  const con1 = P.calcular({ ...v, estiloAntiguo: true });
  assert.equal(con1.estiloAntiguo, true);
  assert.match(con1.titulo, /\(juliano, estilo antiguo\)$/);
  assert.match(con1.equivalente, /se calculó para el 1 de febrero de 1732 d\. C\./);
  assert.doesNotMatch(con1.equivalente, /marca «/);
  assert.equal(con1.resultado.fecha_calculada.anio, 1732);
  assert.notEqual(con1.resultado.jd, sin.resultado.jd);
  // La casilla se ignora si no corresponde (fecha del 25 de marzo en adelante o calendario gregoriano), sin lanzar.
  assert.equal(P.calcular({ ...v, mes: '7', estiloAntiguo: true }).estiloAntiguo, false);
  assert.equal(P.calcular({ ...base, estiloAntiguo: true }).estiloAntiguo, false);
  assert.equal(P.calcular({ ...v, mes: '7' }).dobleFecha, null);
});

test('calcular: lo inválido lanza con un mensaje para mostrar, no un error interno', () => {
  assert.throws(() => P.calcular(con({ anio: '1900', mes: '2', dia: '29' })), /no existe/);
  assert.throws(() => P.calcular(con({ hora: '25' })), /hora debe estar/);
  assert.throws(() => P.calcular(con({ zona: '20' })), /zona debe estar/);
  assert.throws(() => P.calcular(con({ anio: 'x' })), /número entero/);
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
