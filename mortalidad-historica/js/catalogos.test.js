'use strict';
/* Pruebas del lector de CSV, las causas, las epidemias y el registro civil, contra datos/vectores.json. Uso, desde la carpeta del proyecto: node --test 'js/*.test.js' */
const test = require('node:test');
const { assert, tablas, m, vectores } = require('./apoyo.js');

test('el lector de CSV lee lo que dice el archivo', () => {
  assert.equal(tablas.paises.filas.length, 208);
  assert.deepEqual(tablas.epidemias.columnas.slice(0, 3), ['id', 'nombre', 'agente']);
  // Una nota con comas y comillas queda en un solo campo.
  assert.ok(tablas.epidemias.filas.every((f) => f.length === tablas.epidemias.columnas.length));
});

test('causa_moderna: todo el glosario, en mayúsculas y los casos especiales', () => {
  assert.ok(vectores.causa_moderna.length > 200);
  for (const [termino, idioma, esperado] of vectores.causa_moderna) {
    const obtenido = m.causaModerna(termino, idioma).map((r) => [r.causa_id, r.confianza, r.cie10]);
    assert.deepEqual(obtenido, esperado, `${termino} (${idioma})`);
  }
});

test('epidemias_en: por año, región y país', () => {
  assert.ok(vectores.epidemias_en.length > 400);
  for (const [anio, region, pais, ids] of vectores.epidemias_en) {
    assert.deepEqual(m.epidemiasEn(anio, region, pais).map((e) => e.id), ids, JSON.stringify([anio, region, pais]));
  }
});

test('region_de y hitos_de', () => {
  for (const [codigo, region] of vectores.region_de) assert.equal(m.regionDe(codigo), region, codigo);
  for (const [codigo, esperado] of vectores.hitos_de) {
    assert.deepEqual(m.hitosDe(codigo).map((h) => [h.tipo, parseInt(h.desde, 10)]), esperado, codigo);
  }
});
