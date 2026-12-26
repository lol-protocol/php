import { test } from 'node:test';
import assert from 'node:assert/strict';
import { buscarAtuendos, generarFamilia, generarHoja, generarPaleta, generarPersona, generarSVG } from '../../src/index.js';

test('unas opciones que no son un objeto dan el mismo error en todas las entradas', () => {
  for (const entrada of [buscarAtuendos, generarFamilia, generarHoja, generarPaleta, generarPersona, generarSVG]) {
    assert.throws(() => entrada(null), /Las opciones deben ser un objeto/, entrada.name);
  }
});

test('`prendas` y `etnia` mal formadas se rechazan en lugar de reventar o ignorarse', () => {
  for (const prendas of [5, 'camisa', {}]) assert.throws(() => generarPersona({ prendas }), /`prendas` debe ser una lista/);
  assert.throws(() => generarPersona({ prendas: [null] }), /La prenda 1 debe ser un objeto/);
  for (const etnia of [5, true]) assert.throws(() => generarPersona({ etnia }), /Etnia no válida/);
});

test('NaN e Infinity se citan tal cual, no como «null»', () => {
  assert.throws(() => generarPersona({ edad: NaN }), /Edad no válida: NaN\./);
  assert.throws(() => generarFamilia({ anio: Infinity }), /Año no válido: Infinity\./);
});
