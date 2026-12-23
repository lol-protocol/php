'use strict';

// Cómo se escriben los números (js/nucleo/formato.js), en la ficha del visor y en las tablas.

const test = require('node:test');
const assert = require('node:assert/strict');

const F = require('../../js/nucleo/formato.js');

test('numero usa coma decimal y punto de miles', () => {
  assert.equal(F.numero(2439.7, 1), '2.439,7');
  assert.equal(F.numero(384400, 0), '384.400');
  assert.equal(F.numero(0.5, 2), '0,50');
  assert.equal(F.numero(1234567.891, 2), '1.234.567,89');
  assert.equal(F.numero(12, 0), '12');
});

test('cientifico escribe notación con superíndices', () => {
  assert.equal(F.cientifico(5.972e24), '5,97 × 10²⁴');
  assert.equal(F.cientifico(3.301e-5), '3,30 × 10⁻⁵');
});

test('cientifico no escribe nunca «10,00 ×»: al redondear hacia arriba pasa a la potencia siguiente', () => {
  assert.equal(F.cientifico(9.996e22), '1,00 × 10²³');
  assert.equal(F.cientifico(9.994e22), '9,99 × 10²²');
  assert.equal(F.cientifico(9.996e-6), '1,00 × 10⁻⁵');
  assert.equal(F.cientifico(1e21), '1,00 × 10²¹');
});

test('horas: retrógrado con signo menos, días a partir de dos días', () => {
  assert.equal(F.horas(23.934), '23,9 h');
  assert.equal(F.horas(-17.24), '−17,2 h');
  assert.equal(F.horas(1407.6), '58,65 d');
  assert.equal(F.horas(-5832.5), '−243,02 d');
});

test('estrellas: menos decimales cuanto mayor es el valor, y la distancia con su unidad', () => {
  assert.deepEqual([1.711, 44.13, 764].map(F.radioSolar), ['1,71', '44,1', '764']);
  assert.deepEqual([2.063, 16.5].map(F.masaSolar), ['2,06', '16,5']);
  assert.equal(F.distanciaDeEstrella({ valor: 1, unidad: 'UA' }), '1 UA');
  assert.equal(F.distanciaDeEstrella({ valor: 8.6, unidad: 'años luz' }), '8,6 años luz');
  assert.equal(F.distanciaDeEstrella({ valor: 550, unidad: 'años luz' }), '550 años luz');
});
