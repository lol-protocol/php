'use strict';

// Los nombres en 30 idiomas que la página toma de astros-3d/: que estén los nueve astros y que el español sea el mismo.

const test = require('node:test');
const assert = require('node:assert/strict');
const { E } = require('./ayudas.js');
const TEXTOS = require('../../js/pagina/textos.js');
const NOMBRES = require('../../../astros-3d/js/nucleo/nombres.js');
const DATOS = require('../../../astros-3d/datos/estatico/nombres.json');
const { astros } = require('../../../astros-3d/datos/estatico/astros.json');

test('los nueve astros tienen nombre propio en los 30 idiomas, sin recurrir al inglés', () => {
  assert.equal(Object.keys(DATOS.idiomas).length, 30);
  for (const id of E.CUERPOS) {
    for (const idioma of Object.keys(DATOS.idiomas)) {
      const nombre = NOMBRES.nombreEn({ id, nombre: TEXTOS.ASTROS[id] }, idioma, DATOS);
      assert.ok(nombre.texto, `${id} en ${idioma}`);
      assert.equal(nombre.lang, idioma, `${id} en ${idioma}`);
    }
  }
});

test('el nombre en español es el mismo en las dos páginas', () => {
  for (const id of E.CUERPOS) assert.equal(TEXTOS.ASTROS[id], astros.find((a) => a.id === id).nombre);
});
