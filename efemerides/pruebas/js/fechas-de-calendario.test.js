'use strict';

// Fechas de calendario: bisiestos, el año 0, fechas que no existen, conversión entre calendarios y los años a. C.

const test = require('node:test');
const assert = require('node:assert/strict');
const { E } = require('./ayudas.js');

test('el 29 de febrero: 1900 existe en el calendario juliano y no en el gregoriano; 2000 existe en los dos', () => {
  assert.doesNotThrow(() => E.validarFecha(1900, 2, 29, 'juliano'));
  assert.throws(() => E.validarFecha(1900, 2, 29, 'gregoriano'), RangeError);
  assert.doesNotThrow(() => E.validarFecha(2000, 2, 29, 'gregoriano'));
  assert.doesNotThrow(() => E.validarFecha(2000, 2, 29, 'juliano'));
  assert.throws(() => E.validarFecha(2023, 2, 29, 'gregoriano'), RangeError);
  assert.throws(() => E.validarFecha(1901, 2, 29, 'juliano'), RangeError);
});

test('el año 0 existe (1 a. C.) y los años bisiestos negativos también', () => {
  assert.doesNotThrow(() => E.validarFecha(0, 2, 29, 'gregoriano'));
  assert.doesNotThrow(() => E.validarFecha(-4, 2, 29, 'juliano'));
  assert.throws(() => E.validarFecha(-1, 2, 29, 'juliano'), RangeError);
});

test('fechas que no existen o fuera del rango lanzan, con un mensaje que dice por qué', () => {
  assert.throws(() => E.validarFecha(2024, 4, 31, 'gregoriano'), /no existe en el calendario gregoriano/);
  assert.throws(() => E.validarFecha(2024, 13, 1, 'gregoriano'), /mes debe estar entre 1 y 12/);
  assert.throws(() => E.validarFecha(2024, 1, 0, 'gregoriano'), /dia debe estar entre 1 y 31/);
  assert.throws(() => E.validarFecha(-3001, 1, 1, 'gregoriano'), /anio debe estar entre -3000 y 3000/);
  assert.throws(() => E.validarFecha(3001, 1, 1, 'juliano'), RangeError);
  assert.throws(() => E.validarFecha(2000, 1, 1, 'antiguo'), /calendario debe ser/);
  assert.throws(() => E.validarFecha(2000.5, 1, 1, 'gregoriano'), TypeError);
  assert.throws(() => E.validarFecha('2000', 1, 1, 'gregoriano'), TypeError);
  assert.throws(() => E.validarFecha(2000, NaN, 1, 'gregoriano'), TypeError);
});

test('convertir de calendario', () => {
  assert.deepEqual(E.convertirFecha(1582, 10, 15, 'gregoriano', 'juliano'), { anio: 1582, mes: 10, dia: 5 });
  assert.deepEqual(E.convertirFecha(1582, 10, 4, 'juliano', 'gregoriano'), { anio: 1582, mes: 10, dia: 14 });
  assert.deepEqual(E.convertirFecha(1752, 9, 2, 'juliano', 'gregoriano'), { anio: 1752, mes: 9, dia: 13 });
  assert.deepEqual(E.convertirFecha(1918, 2, 14, 'gregoriano', 'juliano'), { anio: 1918, mes: 2, dia: 1 });
  assert.deepEqual(E.convertirFecha(1987, 1, 27, 'gregoriano', 'gregoriano'), { anio: 1987, mes: 1, dia: 27 });
  // Hoy los dos calendarios se llevan 13 días; en 1900 eran 12, y en el año 200 eran 0.
  assert.deepEqual(E.convertirFecha(2024, 3, 1, 'gregoriano', 'juliano'), { anio: 2024, mes: 2, dia: 17 });
  assert.deepEqual(E.convertirFecha(200, 3, 1, 'gregoriano', 'juliano'), { anio: 200, mes: 3, dia: 1 });
  assert.deepEqual(E.convertirFecha(200, 2, 28, 'gregoriano', 'juliano'), { anio: 200, mes: 2, dia: 29 });
});

test('«a. C.» se pasa al año astronómico: 1 a. C. es el año 0', () => {
  assert.equal(E.anioAstronomico(1, 'aC'), 0);
  assert.equal(E.anioAstronomico(44, 'aC'), -43);
  assert.equal(E.anioAstronomico(3001, 'aC'), -3000);
  assert.equal(E.anioAstronomico(2024, 'dC'), 2024);
  assert.throws(() => E.anioAstronomico(0, 'dC'), RangeError);
  assert.throws(() => E.anioAstronomico(5, 'ac'), RangeError);
  assert.throws(() => E.anioAstronomico(1.5, 'dC'), TypeError);
});
