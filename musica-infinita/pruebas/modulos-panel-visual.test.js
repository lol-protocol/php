'use strict';

// panel-visual.js se partió en dos módulos (controles y acciones). Son de navegador: se cargan
// en un contexto aislado, en el orden de index.html, y se comprueba que cada uno traiga su
// montaje y que PanelVisual.crear los use.

const test = require('node:test');
const assert = require('node:assert/strict');
const { cargar: cargarModulos } = require('./ayudas/modulos.js');

function cargar() {
  return cargarModulos({}, ['panel-visual-controles', 'panel-visual-acciones', 'panel-visual']);
}

test('cada módulo del panel trae su montaje y PanelVisual expone crear', () => {
  const v = cargar();
  assert.equal(typeof v.PanelVisualControles.montar, 'function');
  assert.equal(typeof v.PanelVisualAcciones.montar, 'function');
  assert.deepEqual(Object.keys(v.PanelVisual), ['crear']);
});
