'use strict';

// Lo que la página redacta alrededor de la fecha (js/pagina/cielo.js): lunas, estaciones, ángulos y el movimiento de cada fila.

const test = require('node:test');
const assert = require('node:assert/strict');
const { P, con } = require('./ayudas-pagina.js');

const enero2024 = { anio: '2024', mes: '1', dia: '1' };

test('las lunas salen en orden, con la hora de la zona escrita y su margen', () => {
  // Luna nueva del 11 de enero de 2024 a las 11:57 UT; llena del 25 a las 17:54 UT.
  const { lunas } = P.calcular(con(enero2024)).cielo;
  assert.equal(lunas.length, 4);
  assert.equal(lunas[2], 'Luna nueva siguiente: 11 de enero de 2024 d. C., hacia las 12 h (±1 h).');
  assert.equal(lunas[3], 'Luna llena siguiente: 25 de enero de 2024 d. C., hacia las 18 h (±1 h).');
  assert.match(P.calcular(con({ ...enero2024, zona: '-5' })).cielo.lunas[2], /11 de enero de 2024 d\. C\., hacia las 7 h/);
  assert.match(P.calcular(con({ ...enero2024, zona: '13' })).cielo.lunas[2], /12 de enero de 2024 d\. C\., hacia las 1 h/);
});

test('las estaciones son las del año escrito, en su calendario', () => {
  // Equinoccio de marzo de 2024: el 20 a las 3:06 UT.
  const c = P.calcular(con(enero2024)).cielo;
  assert.equal(c.tituloDeEstaciones, 'Solsticios y equinoccios del 2024 d. C. (gregoriano)');
  assert.equal(c.estaciones[0], 'Equinoccio de marzo: 20 de marzo de 2024 d. C., hacia las 3 h (±2 h).');
  assert.equal(c.estaciones.length, 4);
  const antiguo = P.calcular(con({ anio: '44', era: 'aC', mes: '3', dia: '15', calendario: 'juliano' })).cielo;
  assert.equal(antiguo.tituloDeEstaciones, 'Solsticios y equinoccios del 44 a. C. (juliano)');
  assert.ok(antiguo.estaciones.every((t) => t.includes('de 44 a. C.')));
});

test('con el año de estilo antiguo, las estaciones son las del año con que se calculó', () => {
  const v = con({ anio: '1731', mes: '2', dia: '1', calendario: 'juliano', estiloAntiguo: true });
  assert.match(P.calcular(v).cielo.tituloDeEstaciones, /1732 d\. C\./);
});

test('los ángulos nombran la pareja, y sin hora avisan de que son los del mediodía', () => {
  const sinHora = P.calcular(con(enero2024)).cielo;
  assert.ok(sinHora.angulos.length > 0);
  for (const t of sinHora.angulos) assert.match(t, /^\S+ y \S+: \S+ \(\d+°\), a \d+,\d{2}°\.$/);
  assert.match(sinHora.notaDeAngulos, /mediodía/);
  assert.equal(P.calcular(con({ ...enero2024, hora: '8' })).cielo.notaDeAngulos, '');
});

test('cada fila dice si el astro retrocede o está casi detenido', () => {
  const de = (fecha) => Object.fromEntries(P.calcular(con(fecha)).filas.map((f) => [f.id, f.movimiento]));
  const agosto = de({ anio: '2024', mes: '8', dia: '15' });
  assert.equal(agosto.mercurio, 'retrógrado');
  assert.equal(agosto.sol, '');
  assert.equal(agosto.marte, '');
  assert.equal(de({ anio: '2024', mes: '8', dia: '5' }).mercurio, 'casi detenido');
});

test('el primer y el último día del rango calculan, con las lunas que quepan', () => {
  assert.ok(P.calcular(con({ anio: '3001', era: 'aC', mes: '1', dia: '1', calendario: 'juliano', zona: '14', hora: '0' })).cielo.lunas.length >= 2);
  assert.ok(P.calcular(con({ anio: '3000', mes: '12', dia: '31', calendario: 'juliano', zona: '-14', hora: '23.9' })).cielo.lunas.length >= 2);
});
